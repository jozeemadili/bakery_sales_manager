<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Material extends Model
{
    use BelongsToTenant;

    public const BASE_UNITS = ['kg' => 'Kilogram (kg)', 'g' => 'Gram (g)', 'L' => 'Litre (L)', 'ml' => 'Millilitre (ml)', 'pcs' => 'Pieces (pcs)'];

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

    /** Units the material can be received in: its base unit plus purchase units. */
    public function unitOptions(): array
    {
        $options = [['name' => $this->base_unit, 'factor' => 1.0]];
        foreach ($this->units as $u) {
            $options[] = ['name' => $u->name, 'factor' => (float) $u->factor];
        }

        return $options;
    }
}
