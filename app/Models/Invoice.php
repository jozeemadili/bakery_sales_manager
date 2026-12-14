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

    /** Not yet a sale: a proforma waits for the customer; a cancelled one never became an invoice. */
    public const DRAFT = ['proforma', 'cancelled'];

    /**
     * Revenue, debt and stock only count issued invoices, so proformas are hidden by default.
     * Use Invoice::withDrafts() where they must be seen (invoice list, customer page, POS).
     */
    protected static function booted(): void
    {
        static::addGlobalScope('issued', fn ($q) => $q->whereNotIn($q->getModel()->getTable().'.status', self::DRAFT));
    }

    public static function withDrafts()
    {
        return static::withoutGlobalScope('issued');
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return static::withDrafts()->where($field ?? 'id', $value)->firstOrFail();
    }

    public function isProforma(): bool
    {
        return $this->status === 'proforma';
    }

    public function isDraft(): bool
    {
        return in_array($this->status, self::DRAFT, true);
    }

    protected function casts(): array
    {
        return ['date' => 'date', 'due_date' => 'date', 'confirmed_at' => 'datetime', 'subtotal' => 'float', 'discount' => 'float', 'total' => 'float', 'paid' => 'float', 'cost' => 'float'];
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

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function balance(): float
    {
        return round($this->total - $this->paid, 2);
    }

    public function refreshStatus(): void
    {
        if ($this->isDraft()) {
            return;
        }
        $this->status = $this->paid <= 0 ? 'unpaid' : ($this->paid + 0.005 >= $this->total ? 'paid' : 'partial');
        $this->save();
    }

    public function daysOverdue(): int
    {
        return $this->due_date && $this->status !== 'paid' && $this->due_date->isPast()
            ? (int) $this->due_date->diffInDays(now()) : 0;
    }
}
