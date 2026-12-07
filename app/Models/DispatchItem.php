<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DispatchItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['qty_sent' => 'float', 'qty_received' => 'float', 'unit_cost' => 'float', 'price' => 'float'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
