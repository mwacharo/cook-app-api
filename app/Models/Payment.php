<?php


// Payment Model
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'user_id',
        'provider',
        'transaction_id',
        'reference',
        'amount',
        'currency',
        'status',
        'type',
        'payment_method',
        'failure_reason',
        'provider_response',
        'metadata',
        'paid_at',
        'processed_at',
        'gateway_reference'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'provider_response' => 'array',
        'metadata' => 'array',
        'paid_at' => 'timestamp',
        'processed_at' => 'timestamp'
    ];

    // Relationships
    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    // Scopes
    public function scopeSuccessful($query)
    {
        return $query->where('status', 'paid');
    }

    public function scopeFailed($query)
    {
        return $query->whereIn('status', ['failed', 'cancelled']);
    }

    public function scopeRefunded($query)
    {
        return $query->whereIn('status', ['refunded', 'partial_refund']);
    }

    // Methods
    public function markAsPaid(array $providerResponse = []): void
    {
        $this->update([
            'status' => 'paid',
            'paid_at' => now(),
            'provider_response' => $providerResponse
        ]);
    }

    protected static function booted()
    {
        static::creating(function (Payment $payment) {
            if (!$payment->reference) {
                $payment->reference = 'PAY_' . strtoupper(uniqid());
            }
        });
    }
}
