<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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

    public const TENANT_ROLES = ['owner', 'manager', 'chef', 'store_keeper', 'attendant', 'accountant'];

    /** Which roles may do what. Checked through Gate (see AppServiceProvider). */
    public const ABILITIES = [
        'settings' => ['owner', 'manager'],
        'users' => ['owner', 'manager'],
        'stations' => ['owner', 'manager'],
        'set_price' => ['owner', 'manager'],
        'unlimited_discount' => ['owner', 'manager'],
        'materials' => ['owner', 'manager', 'chef', 'store_keeper'],
        'products' => ['owner', 'manager', 'chef'],
        'production' => ['owner', 'manager', 'chef'],
        'dispatch' => ['owner', 'manager', 'chef'],
        'receive_dispatch' => ['owner', 'manager', 'attendant'],
        'pos' => ['owner', 'manager', 'attendant'],
        'invoices' => ['owner', 'manager', 'attendant', 'accountant'],
        'customers' => ['owner', 'manager', 'attendant', 'accountant'],
        'day_closing' => ['owner', 'manager', 'attendant'],
        'reports' => ['owner', 'manager', 'accountant'],
        'expenses' => ['owner', 'manager', 'accountant'],
    ];

    protected $fillable = ['tenant_id', 'name', 'email', 'role', 'phone', 'is_active', 'locale', 'password'];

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

    public function stations(): BelongsToMany
    {
        return $this->belongsToMany(Station::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function canManageSettings(): bool
    {
        return in_array($this->role, ['owner', 'manager'], true);
    }

    public function hasAbility(string $ability): bool
    {
        return in_array($this->role, self::ABILITIES[$ability] ?? [], true);
    }

    /** Owners, managers and accountants see every station; others only the ones assigned to them. */
    public function accessibleStations(): Collection
    {
        $query = in_array($this->role, ['owner', 'manager', 'accountant'], true)
            ? Station::query()
            : $this->stations();

        return $query->where('stations.is_active', true)->orderBy('stations.name')->get();
    }

    public function canUseStation(Station|int $station): bool
    {
        $id = $station instanceof Station ? $station->id : $station;

        return $this->accessibleStations()->contains('id', $id);
    }

    public function roleLabel(): string
    {
        return __(self::ROLES[$this->role] ?? ucfirst($this->role));
    }
}
