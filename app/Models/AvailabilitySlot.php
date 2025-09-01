<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class AvailabilitySlot extends Model
{
    use HasFactory;

    protected $fillable = [
        'cook_id', 'start_at', 'end_at', 'is_recurring', 
        'weekday', 'status', 'notes'
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'is_recurring' => 'boolean'
    ];

    // Relationships
    public function cook()
    {
        return $this->belongsTo(Cook::class);
    }

    // Scopes
    public function scopeAvailable($query)
    {
        return $query->where('status', 'available');
    }

    public function scopeForDate($query, \DateTime $date)
    {
        return $query->whereDate('start_at', '<=', $date)
                    ->whereDate('end_at', '>=', $date);
    }

    public function scopeOverlapping($query, \DateTime $start, \DateTime $end)
    {
        return $query->where(function ($q) use ($start, $end) {
            $q->where(function ($subQ) use ($start, $end) {
                $subQ->where('start_at', '<=', $start)
                     ->where('end_at', '>', $start);
            })->orWhere(function ($subQ) use ($start, $end) {
                $subQ->where('start_at', '<', $end)
                     ->where('end_at', '>=', $end);
            })->orWhere(function ($subQ) use ($start, $end) {
                $subQ->where('start_at', '>=', $start)
                     ->where('end_at', '<=', $end);
            });
        });
    }

    // Methods
    public function isAvailableForBooking(\DateTime $start, \DateTime $end): bool
    {
        return $this->status === 'available' 
               && $this->start_at <= $start 
               && $this->end_at >= $end;
    }
}