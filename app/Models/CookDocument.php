<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CookDocument extends Model
{
    /** @use HasFactory<\Database\Factories\CookDocumentFactory> */
    use HasFactory;

    protected $fillable = [
        'cook_id',
        'type',
        'file_path',
        'status',
        'verified_at',
    ];
}
