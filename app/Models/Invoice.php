<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use BelongsToTenant;

    protected $guarded = ['id', 'tenant_id'];

    protected function casts(): array
    {
        return ['date' => 'date', 'due_date' => 'date', 'subtotal' => 'float', 'discount' => 'float', 'total' => 'float', 'paid' => 'float', 'cost' => 'float'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function balance(): float
    {
        return round($this->total - $this->paid, 2);
    }

    public function refreshStatus(): void
    {
        $this->status = $this->paid <= 0 ? 'unpaid' : ($this->paid + 0.005 >= $this->total ? 'paid' : 'partial');
        $this->save();
    }

    public function daysOverdue(): int
    {
        return $this->due_date && $this->status !== 'paid' && $this->due_date->isPast()
            ? (int) $this->due_date->diffInDays(now()) : 0;
    }
}
