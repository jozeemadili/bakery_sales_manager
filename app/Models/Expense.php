<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A running cost of the business (not a material): electricity, rent, salaries, transport... */
class Expense extends Model
{
    use BelongsToTenant;

    public const CATEGORIES = [
        'electricity' => 'Electricity (LUKU)',
        'water' => 'Water',
        'gas' => 'Gas & fuel',
        'generator' => 'Generator fuel',
        'rent' => 'Rent',
        'salaries' => 'Salaries & wages',
        'transport' => 'Transport & delivery',
        'waste' => 'Waste collection',
        'repairs' => 'Repairs & maintenance',
        'cleaning' => 'Cleaning supplies',
        'taxes' => 'Taxes, licences & fees',
        'phone' => 'Phone & internet',
        'other' => 'Other',
    ];

    protected $guarded = ['id', 'tenant_id'];

    protected function casts(): array
    {
        return ['date' => 'date', 'amount' => 'float'];
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function categoryLabel(): string
    {
        return __(self::CATEGORIES[$this->category] ?? ucfirst($this->category));
    }
}
