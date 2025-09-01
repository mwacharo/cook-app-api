<?php

// Pricing Service
namespace App\Services;

use App\Models\Cook;
use App\Models\SystemConfig;

class PricingService
{
    /**
     * Calculate pricing quote for booking
     */
    public function calculateQuote(array $bookingData): array
    {
        $cook = Cook::findOrFail($bookingData['cook_id']);
        
        $startAt = \Carbon\Carbon::parse($bookingData['start_at']);
        $endAt = \Carbon\Carbon::parse($bookingData['end_at']);
        $durationHours = $startAt->diffInMinutes($endAt) / 60;
        
        // Base calculation
        $baseAmount = max($cook->base_rate, $cook->hourly_rate * $durationHours);
        
        // Guest count multiplier
        $guestCount = $bookingData['guest_count'] ?? 1;
        if ($guestCount > 4) {
            $baseAmount *= (1 + (($guestCount - 4) * 0.1)); // 10% per additional guest
        }

        // Time-based surge pricing
        $surgeMultiplier = $this->getSurgeMultiplier($startAt);
        $subtotal = $baseAmount * $surgeMultiplier;

        // Platform fee
        $platformFeePercent = SystemConfig::get('platform_fee_percent', 10);
        $platformFee = $subtotal * ($platformFeePercent / 100);

        // Tax calculation
        $taxPercent = SystemConfig::get('tax_percent', 16); // VAT
        $tax = ($subtotal + $platformFee) * ($taxPercent / 100);

        $total = $subtotal + $platformFee + $tax;

        return [
            'base_amount' => round($baseAmount, 2),
            'surge_multiplier' => $surgeMultiplier,
            'subtotal' => round($subtotal, 2),
            'platform_fee' => round($platformFee, 2),
            'platform_fee_percent' => $platformFeePercent,
            'tax' => round($tax, 2),
            'tax_percent' => $taxPercent,
            'total' => round($total, 2),
            'currency' => 'KES',
            'breakdown' => [
                'duration_hours' => $durationHours,
                'hourly_rate' => $cook->hourly_rate,
                'base_rate' => $cook->base_rate,
                'guest_count' => $guestCount,
                'is_surge_time' => $surgeMultiplier > 1
            ]
        ];
    }

    private function getSurgeMultiplier(\Carbon\Carbon $startTime): float
    {
        $hour = $startTime->hour;
        $isWeekend = $startTime->isWeekend();
        $isShortNotice = $startTime->diffInHours(now()) < 24;

        $multiplier = 1.0;

        // Peak hours (dinner time)
        if ($hour >= 18 && $hour <= 21) {
            $multiplier += 0.2;
        }

        // Weekend premium
        if ($isWeekend) {
            $multiplier += 0.15;
        }

        // Short notice booking
        if ($isShortNotice) {
            $multiplier += 0.1;
        }

        return min($multiplier, 1.5); // Cap at 50% surge
    }
}
