<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaterialUnit extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['factor' => 'float'];
    }
}
