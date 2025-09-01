<?php

// Analytics Service
namespace App\Services;

use App\Models\Booking;
use App\Models\Cook;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    /**
     * Get platform overview metrics
     */
    public function getPlatformMetrics(int $days = 30): array
    {
        $startDate = now()->subDays($days);

        return [
            'bookings' => [
                'total' => Booking::where('created_at', '>=', $startDate)->count(),
                'completed' => Booking::completed()->where('created_at', '>=', $startDate)->count(),
                'cancelled' => Booking::cancelled()->where('created_at', '>=', $startDate)->count(),
                'revenue' => Booking::completed()
                    ->where('created_at', '>=', $startDate)
                    ->sum('total'),
                'platform_revenue' => Booking::completed()
                    ->where('created_at', '>=', $startDate)
                    ->sum('platform_fee')
            ],
            'users' => [
                'new_clients' => User::whereHas('roles', fn($q) => $q->where('name', 'client'))
                    ->where('created_at', '>=', $startDate)
                    ->count(),
                'new_cooks' => Cook::where('created_at', '>=', $startDate)->count(),
                'active_cooks' => Cook::verified()
                    ->whereHas('bookings', fn($q) => $q->where('created_at', '>=', $startDate))
                    ->count()
            ],
            'performance' => [
                'avg_booking_value' => Booking::completed()
                    ->where('created_at', '>=', $startDate)
                    ->avg('total'),
                'completion_rate' => $this->calculateCompletionRate($startDate),
                'avg_rating' => Cook::whereHas('reviews', fn($q) => $q->where('created_at', '>=', $startDate))
                    ->avg('rating_avg')
            ]
        ];
    }

    /**
     * Get cook performance metrics
     */
    public function getCookMetrics(Cook $cook, int $days = 30): array
    {
        $startDate = now()->subDays($days);

        return [
            'bookings' => [
                'total' => $cook->bookings()->where('created_at', '>=', $startDate)->count(),
                'completed' => $cook->bookings()->completed()->where('created_at', '>=', $startDate)->count(),
                'revenue' => $cook->bookings()->completed()
                    ->where('created_at', '>=', $startDate)
                    ->sum('subtotal'),
            ],
            'rating' => [
                'current' => $cook->rating_avg,
                'total_reviews' => $cook->rating_count,
                'recent_reviews' => $cook->reviews()
                    ->where('created_at', '>=', $startDate)
                    ->avg('rating')
            ],
            'availability' => [
                'utilization_rate' => $this->calculateUtilizationRate($cook, $days)
            ]
        ];
    }

    private function calculateCompletionRate(\Carbon\Carbon $startDate): float
    {
        $total = Booking::where('created_at', '>=', $startDate)
            ->whereIn('status', ['completed', 'cancelled_by_client', 'cancelled_by_cook'])
            ->count();

        $completed = Booking::completed()->where('created_at', '>=', $startDate)->count();

        return $total > 0 ? round(($completed / $total) * 100, 2) : 0;
    }

    private function calculateUtilizationRate(Cook $cook, int $days): float
    {
        $totalSlots = $cook->availabilitySlots()
            ->where('start_at', '>=', now()->subDays($days))
            ->count();

        $bookedSlots = $cook->availabilitySlots()
            ->where('status', 'booked')
            ->where('start_at', '>=', now()->subDays($days))
            ->count();

        return $totalSlots > 0 ? round(($bookedSlots / $totalSlots) * 100, 2) : 0;
    }
}