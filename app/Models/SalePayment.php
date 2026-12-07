<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalePayment extends Model
{
    public const METHODS = ['cash' => 'Cash', 'mpesa' => 'M-Pesa', 'tigopesa' => 'Mixx by Yas', 'airtelmoney' => 'Airtel Money', 'halopesa' => 'HaloPesa', 'bank' => 'Bank', 'card' => 'Card'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['amount' => 'float'];
    }
}
