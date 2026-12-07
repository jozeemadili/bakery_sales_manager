<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DayClosingItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['expected' => 'float', 'counted' => 'float', 'returned' => 'float', 'wasted' => 'float', 'variance' => 'float'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
