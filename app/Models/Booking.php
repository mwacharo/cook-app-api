<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = [
        'code',
        'customer_id',
        'cook_id',
        'address',
        'latitude',
        'longitude',
        'start_at',
        'end_at',
        'status',
        'subtotal',
        'platform_fee',
        'tax',
        'total',
        'currency',
        'menu_items',
        'guest_count',
        'special_instructions',
        'reference',
        'service_type_id',
        // Added missing variables
        // 'service_type',

        'service_date',
        'service_time',
        'duration_hours',
        'location',
        'special_requests',
        'dietary_requirements',
        'total_amount',
        'cook_earnings',
        'notes',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'requested_at' => 'datetime',
        'accepted_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'platform_fee' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'menu_items' => 'array'
    ];

    // Relationships
    public function client()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function cook()
    {
        return $this->belongsTo(Cook::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function dispute()
    {
        return $this->hasOne(Dispute::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->whereIn('status', ['pending', 'accepted', 'in_progress']);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeCancelled($query)
    {
        return $query->whereIn('status', ['cancelled_by_client', 'cancelled_by_cook']);
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where(function($q) use ($userId) {
            $q->where('customer_id', $userId)
              ->orWhereHas('cook', fn($query) => $query->where('user_id', $userId));
        });
    }

    public function scopeUpcoming($query)
    {
        return $query->where('start_at', '>', now())
                    ->whereIn('status', ['pending', 'accepted']);
    }

    public function scopePast($query)
    {
        return $query->where('end_at', '<', now());
    }

    // Methods
    public function generateCode(): string
    {
        do {
            $code = 'BK' . strtoupper(substr(uniqid(), -8));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['pending', 'accepted']) 
               && $this->start_at > now()->addHours(24);
    }

    public function canBeStarted(): bool
    {
        return $this->status === 'accepted' 
               && now()->between(
                   $this->start_at->subMinutes(15),
                   $this->start_at->addMinutes(15)
               );
    }

    public function getDurationInHours(): float
    {
        return $this->start_at->diffInMinutes($this->end_at) / 60;
    }

    protected static function booted()
    {
        static::creating(function (Booking $booking) {
            $booking->code = $booking->generateCode();
            $booking->requested_at = now();
        });
    }
}

