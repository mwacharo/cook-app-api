<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Events\BookingAccepted;
use App\Events\BookingCancelled;
use App\Events\BookingCompleted;
use App\Events\BookingCreated;
use App\Jobs\SendBookingNotification;
use App\Jobs\ProcessPayout;
use App\Models\Booking;
use App\Models\Cook;
use App\Services\PricingService;
use App\Services\PaymentService;
use App\Services\SystemConfig;

class BookingService
{
    public function __construct(
        private PricingService $pricingService,
        private PaymentService $paymentService
    ) {}

    /**
     * Create new booking with availability validation and payment
     */
    public function create(User $client, array $data): Booking
    {
        $cook = Cook::findOrFail($data['cook_id']);
        
        // Validate availability with row-level locking to prevent double booking
        $this->validateAvailability($cook, $data['start_at'], $data['end_at']);

        // Calculate pricing
        $pricing = $this->pricingService->calculateQuote($data);

        DB::transaction(function () use ($client, $cook, $data, $pricing, &$booking) {
            // Create booking
            $booking = Booking::create([
                'customer_id' => $client->id,
                'cook_id' => $cook->id,
                'address' => $data['address'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'start_at' => $data['start_at'],
                'end_at' => $data['end_at'],
                'guest_count' => $data['guest_count'],
                'menu_items' => $data['menu_items'] ?? [],
                'special_instructions' => $data['special_instructions'] ?? null,
                'subtotal' => $pricing['subtotal'],
                'platform_fee' => $pricing['platform_fee'],
                'tax' => $pricing['tax'],
                'total' => $pricing['total'],
                'status' => 'pending'
            ]);

            // Block availability slot
            $this->blockAvailabilitySlot($cook, $data['start_at'], $data['end_at']);

            // Initialize payment
            if (isset($data['payment_provider'])) {
                $this->paymentService->initiate(
                    $booking,
                    $data['payment_provider'],
                    $data['payment_details'] ?? []
                );
            }
        });

        // Dispatch events
        event(new BookingCreated($booking));
        SendBookingNotification::dispatch($booking, 'created');

        return $booking;
    }

    /**
     * Cook accepts booking
     */
    public function accept(Booking $booking, User $cook): void
    {
        if ($booking->status !== 'pending') {
            throw new \Exception('Booking cannot be accepted in current status: ' . $booking->status);
        }

        if ($booking->cook->user_id !== $cook->id) {
            throw new \Exception('Unauthorized to accept this booking');
        }

        $booking->update([
            'status' => 'accepted',
            'accepted_at' => now()
        ]);

        event(new BookingAccepted($booking));
        SendBookingNotification::dispatch($booking, 'accepted');
    }

    /**
     * Start booking (check-in)
     */
    public function start(Booking $booking): void
    {
        if (!$booking->canBeStarted()) {
            throw new \Exception('Booking cannot be started at this time');
        }

        $booking->update([
            'status' => 'in_progress',
            'started_at' => now()
        ]);

        SendBookingNotification::dispatch($booking, 'started');
    }

    /**
     * Complete booking
     */
    public function complete(Booking $booking): void
    {
        if ($booking->status !== 'in_progress') {
            throw new \Exception('Booking is not in progress');
        }

        $booking->update([
            'status' => 'completed',
            'completed_at' => now()
        ]);

        // Update cook statistics
        $booking->cook->increment('booking_count');

        // Schedule payout to cook
        $this->schedulePayout($booking);

        event(new BookingCompleted($booking));
        SendBookingNotification::dispatch($booking, 'completed');
    }

    /**
     * Cancel booking with refund logic
     */
    public function cancel(Booking $booking, User $user, string $reason): void
    {
        if (!$booking->canBeCancelled()) {
            throw new \Exception('Booking cannot be cancelled');
        }

        $cancellationType = $booking->customer_id === $user->id ? 'cancelled_by_client' : 'cancelled_by_cook';
        
        $booking->update([
            'status' => $cancellationType,
            'cancellation_reason' => $reason
        ]);

        // Process refund based on cancellation policy
        $this->processRefund($booking, $cancellationType);

        // Free up availability slot
        $this->freeAvailabilitySlot($booking->cook, $booking->start_at, $booking->end_at);

        event(new BookingCancelled($booking, $reason));
        SendBookingNotification::dispatch($booking, 'cancelled');
    }

    private function validateAvailability(Cook $cook, $startAt, $endAt): void
    {
        $hasConflict = DB::table('availability_slots')
            ->where('cook_id', $cook->id)
            ->where('status', 'booked')
            ->where(function ($query) use ($startAt, $endAt) {
                $query->whereBetween('start_at', [$startAt, $endAt])
                      ->orWhereBetween('end_at', [$startAt, $endAt])
                      ->orWhere(function ($subQuery) use ($startAt, $endAt) {
                          $subQuery->where('start_at', '<=', $startAt)
                                   ->where('end_at', '>=', $endAt);
                      });
            })
            ->lockForUpdate()
            ->exists();

        if ($hasConflict) {
            throw new \Exception('Cook is not available for the selected time slot');
        }
    }

    private function blockAvailabilitySlot(Cook $cook, $startAt, $endAt): void
    {
        // Mark overlapping slots as booked
        $cook->availabilitySlots()
            ->overlapping($startAt, $endAt)
            ->update(['status' => 'booked']);
    }

    private function freeAvailabilitySlot(Cook $cook, $startAt, $endAt): void
    {
        $cook->availabilitySlots()
            ->overlapping($startAt, $endAt)
            ->update(['status' => 'available']);
    }

    private function processRefund(Booking $booking, string $cancellationType): void
    {
        $refundAmount = $this->calculateRefund($booking, $cancellationType);
        
        if ($refundAmount > 0) {
            $this->paymentService->refund($booking, $refundAmount);
        }
    }

    private function calculateRefund(Booking $booking, string $cancellationType): float
    {
        $hoursUntilStart = now()->diffInHours($booking->start_at, false);
        
        // Client cancellation policy
        if ($cancellationType === 'cancelled_by_client') {
            if ($hoursUntilStart >= 24) {
                return $booking->total * 0.9; // 90% refund
            } elseif ($hoursUntilStart >= 2) {
                return $booking->total * 0.5; // 50% refund
            } else {
                return 0; // No refund
            }
        }

        // Cook cancellation = full refund
        return $booking->total;
    }

    private function schedulePayout(Booking $booking): void
    {
        $platformFeePercent = SystemConfig::get('platform_fee_percent', 10);
        $cookPayout = $booking->subtotal * (1 - $platformFeePercent / 100);

        // Queue payout job for next business day
        \App\Jobs\ProcessPayout::dispatch($booking->cook, $cookPayout)
            ->delay(now()->addBusinessDay());
    }
}