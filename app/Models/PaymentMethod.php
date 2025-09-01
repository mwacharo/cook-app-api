<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PaymentMethod extends Model
{
    /** @use HasFactory<\Database\Factories\PaymentMethodFactory> */
    use HasFactory;

    protected $fillable = [
        'type',
        'provider',
        'last_four',
        'brand',
        'is_default',
        'gateway_payment_method_id',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];
}
