<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Material extends Model
{
    use BelongsToTenant;

    public const BASE_UNITS = ['kg' => 'Kilogram (kg)', 'g' => 'Gram (g)', 'L' => 'Litre (L)', 'ml' => 'Millilitre (ml)', 'pcs' => 'Pieces (pcs)'];

    /** Metric units every material can also be counted in: stored kg can be entered as g, L as ml, and back. */
    public const METRIC = ['kg' => ['g' => 0.001], 'g' => ['kg' => 1000], 'L' => ['ml' => 0.001], 'ml' => ['L' => 1000]];

    protected $guarded = ['id', 'tenant_id', 'stock_qty', 'avg_cost'];

    protected function casts(): array
    {
        return ['stock_qty' => 'float', 'avg_cost' => 'float', 'reorder_level' => 'float', 'is_active' => 'boolean'];
    }

    public function units(): HasMany
    {
        return $this->hasMany(MaterialUnit::class);
    }

    public function isLow(): bool
    {
        return $this->reorder_level > 0 && $this->stock_qty <= $this->reorder_level;
    }

    /** Units the material can be entered in: base unit, its metric sibling (kg/g, L/ml) and purchase units. */
    public function unitOptions(): array
    {
        $options = [['name' => $this->base_unit, 'factor' => 1.0]];
        foreach (self::METRIC[$this->base_unit] ?? [] as $name => $factor) {
            $options[] = ['name' => $name, 'factor' => $factor];
        }
        foreach ($this->units as $u) {
            if (! collect($options)->contains('name', $u->name)) {
                $options[] = ['name' => $u->name, 'factor' => (float) $u->factor];
            }
        }

        return $options;
    }

    /** A base quantity shown the way people say it: 0.25 kg -> [250, 'g'], 0.5 L -> [500, 'ml']. */
    public function friendly(float $qty): array
    {
        foreach (self::METRIC[$this->base_unit] ?? [] as $name => $factor) {
            if ($factor < 1 && $qty > 0 && $qty < 1) {
                return [round($qty / $factor, 3), $name];
            }
        }

        return [round($qty, 3), $this->base_unit];
    }

    /** Base units in one of the given unit (null or empty = base unit); null when the unit is not offered. */
    public function factorFor(?string $unit): ?float
    {
        if ($unit === null || $unit === '' || $unit === $this->base_unit) {
            return 1.0;
        }

        return collect($this->unitOptions())->firstWhere('name', $unit)['factor'] ?? null;
    }
}
