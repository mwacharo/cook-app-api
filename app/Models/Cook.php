<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MatanYadaev\EloquentSpatial\Objects\Point;
use MatanYadaev\EloquentSpatial\Traits\HasSpatial;

class Cook extends Model
{
    use HasFactory, HasSpatial;

    protected $fillable = [
        'user_id', 'bio', 'cuisines', 'specialties', 'experience_years',
        'base_rate', 'hourly_rate', 'service_radius_km', 'location',
        'verification_status', 'documents', 'is_available', 'settings',
        'minimum_hours', 'maximum_hours', 'rating', 'total_bookings',
        'verified_at', 'verified_by', 'rating_avg', 'rating_count', 'booking_count'
    ];

    protected $casts = [
        'cuisines' => 'array',
        'specialties' => 'array',
        'documents' => 'array',
        'settings' => 'array',
        'location' => Point::class,
        'verified_at' => 'timestamp',
        'base_rate' => 'decimal:2',
        'hourly_rate' => 'decimal:2',
        'rating_avg' => 'decimal:2',
        'is_available' => 'boolean'
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function availabilitySlots()
    {
        return $this->hasMany(AvailabilitySlot::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'reviewee_id', 'user_id');
    }

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // Scopes
    public function scopeVerified($query)
    {
        return $query->where('verification_status', 'verified');
    }

    public function scopeAvailable($query)
    {
        return $query->where('is_available', true)
                    ->where('verification_status', 'verified');
    }

    public function scopeWithinRadius($query, float $lat, float $lng, int $radiusKm)
    {
        return $query->whereRaw(
            'ST_Distance_Sphere(location, ST_GeomFromText(?, 4326)) <= ? * 1000',
            ["POINT($lng $lat)", $radiusKm]
        );
    }

    public function scopeByCuisine($query, string $cuisine)
    {
        return $query->whereJsonContains('cuisines', $cuisine);
    }

    public function scopeByRatingMinimum($query, float $minRating)
    {
        return $query->where('rating_avg', '>=', $minRating);
    }

    public function scopeOrderByDistance($query, float $lat, float $lng)
    {
        return $query->orderByRaw(
            'ST_Distance_Sphere(location, ST_GeomFromText(?, 4326)) ASC',
            ["POINT($lng $lat)"]
        );
    }

    public function scopeOrderByPopularity($query)
    {
        return $query->orderByDesc('booking_count')
                    ->orderByDesc('rating_avg');
    }

    // Methods
    public function updateRating(): void
    {
        $reviews = $this->reviews()->where('is_visible', true);
        $this->update([
            'rating_avg' => $reviews->avg('rating') ?? 0,
            'rating_count' => $reviews->count()
        ]);
    }

    public function getDistanceFromPoint(float $lat, float $lng): float
    {
        if (!$this->location) return 0;
        
        return \DB::selectOne(
            'SELECT ST_Distance_Sphere(location, ST_GeomFromText(?, 4326)) / 1000 as distance FROM cooks WHERE id = ?',
            ["POINT($lng $lat)", $this->id]
        )->distance ?? 0;
    }

    public function isAvailableAt(\DateTime $startTime, \DateTime $endTime): bool
    {
        return $this->availabilitySlots()
            ->where('status', 'available')
            ->where('start_at', '<=', $startTime)
            ->where('end_at', '>=', $endTime)
            ->exists();
    }
}

