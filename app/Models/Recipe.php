<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recipe extends Model
{
    use BelongsToTenant;

    protected $guarded = ['id', 'tenant_id'];

    protected function casts(): array
    {
        return ['yield_qty' => 'float'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(RecipeItem::class);
    }

    /** Material cost of one finished piece at current average costs. */
    public function unitCost(): float
    {
        if ($this->yield_qty <= 0) {
            return 0;
        }

        return $this->items->sum(fn ($i) => $i->qty * $i->material->avg_cost) / $this->yield_qty;
    }
}
