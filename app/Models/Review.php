<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


// Review Model
class Review extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id', 'reviewer_id', 'reviewee_id', 'reviewer_type',
        'rating', 'comment', 'criteria_ratings', 'is_visible', 'is_verified'
    ];

    protected $casts = [
        'criteria_ratings' => 'array',
        'is_visible' => 'boolean',
        'is_verified' => 'boolean'
    ];

    // Relationships
    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function reviewee()
    {
        return $this->belongsTo(User::class, 'reviewee_id');
    }

    // Scopes
    public function scopeVisible($query)
    {
        return $query->where('is_visible', true);
    }

    public function scopeForCook($query, int $cookUserId)
    {
        return $query->where('reviewee_id', $cookUserId)
                    ->where('reviewer_type', 'client');
    }

    public function scopeByClient($query, int $clientId)
    {
        return $query->where('reviewee_id', $clientId)
                    ->where('reviewer_type', 'cook');
    }
}

