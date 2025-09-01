<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;



class DeviceToken extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'token', 'platform', 'device_id', 
        'is_active', 'last_used_at'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_used_at' => 'timestamp'
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByPlatform($query, string $platform)
    {
        return $query->where('platform', $platform);
    }

    // Methods
    public function markAsUsed(): void
    {
        $this->update(['last_used_at' => now()]);
    }
}