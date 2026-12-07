<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Platform roles have no tenant; the rest belong to one bakery. */
    public const ROLES = [
        'super_admin' => 'Super Admin (Platform)',
        'owner' => 'Owner / Admin',
        'manager' => 'Manager',
        'chef' => 'Chef (Production)',
        'store_keeper' => 'Store Keeper',
        'attendant' => 'Sales Attendant',
        'accountant' => 'Accountant',
    ];

    protected $fillable = ['tenant_id', 'name', 'email', 'role', 'phone', 'is_active', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['role' => 'owner', 'is_active' => true];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function canManageSettings(): bool
    {
        return in_array($this->role, ['owner', 'manager'], true);
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? ucfirst($this->role);
    }
}
