<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockMovement extends Model
{
    use BelongsToTenant;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['qty' => 'float', 'unit_cost' => 'float', 'date' => 'date'];
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}
