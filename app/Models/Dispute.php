<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Dispute extends Model
{
    use HasFactory;

    protected $fillable = [
        'dispute_id', 'booking_id', 'raised_by', 'type', 'subject',
        'description', 'evidence', 'status', 'assigned_to', 
        'resolution', 'refund_amount'
    ];

    protected $casts = [
        'evidence' => 'array',
        'refund_amount' => 'decimal:2'
    ];

    // Relationships
    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function raisedBy()
    {
        return $this->belongsTo(User::class, 'raised_by');
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    // Scopes
    public function scopeOpen($query)
    {
        return $query->whereIn('status', ['open', 'investigating']);
    }

    public function scopeClosed($query)
    {
        return $query->whereIn('status', ['resolved', 'closed']);
    }

    // Methods
    public function generateDisputeId(): string
    {
        do {
            $id = 'DIS' . date('Ymd') . rand(1000, 9999);
        } while (static::where('dispute_id', $id)->exists());

        return $id;
    }

    protected static function booted()
    {
        static::creating(function (Dispute $dispute) {
            $dispute->dispute_id = $dispute->generateDisputeId();
        });
    }
}