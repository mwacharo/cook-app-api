<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CookAvailability extends Model
{
    /** @use HasFactory<\Database\Factories\CookAvailabilityFactory> */
    use HasFactory;

    protected $fillable = [
        'cook_id',
        'day_of_week',
        'start_time',
        'end_time',
        'is_available',
        'specific_date',
    ];
}
