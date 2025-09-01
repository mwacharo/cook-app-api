<?php

namespace App\Services;

use App\Models\Cook;
use App\Models\SystemConfig;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CookSearchService
{
    /**
     * Advanced cook search with spatial queries and performance optimization
     */
    public function search(array $filters): array
    {
        $query = Cook::query()
            ->with(['user:id,first_name,last_name,avatar_url'])
            ->verified()
            ->available();

        // Spatial filtering - prioritize nearby cooks
        if (isset($filters['lat']) && isset($filters['lng'])) {
            $radiusKm = $filters['radius'] ?? 10;
            
            $query->withinRadius($filters['lat'], $filters['lng'], $radiusKm)
                  ->orderByDistance($filters['lat'], $filters['lng']);
        }

        // Cuisine filtering
        if (isset($filters['cuisine'])) {
            $query->byCuisine($filters['cuisine']);
        }

        // Rating filtering
        if (isset($filters['min_rating'])) {
            $query->byRatingMinimum($filters['min_rating']);
        }

        // Price filtering
        if (isset($filters['max_price'])) {
            $query->where('hourly_rate', '<=', $filters['max_price']);
        }

        // Availability filtering for specific date/time
        if (isset($filters['availability_date']) && isset($filters['availability_time'])) {
            $requestedDateTime = \Carbon\Carbon::parse($filters['availability_date'] . ' ' . $filters['availability_time']);
            
            $query->whereHas('availabilitySlots', function ($subQuery) use ($requestedDateTime) {
                $subQuery->available()
                         ->where('start_at', '<=', $requestedDateTime)
                         ->where('end_at', '>', $requestedDateTime);
            });
        }

        // Sorting
        $this->applySorting($query, $filters);

        // Pagination
        $perPage = min($filters['per_page'] ?? 15, 50);
        $page = $filters['page'] ?? 1;
        
        $cooks = $query->paginate($perPage, ['*'], 'page', $page);

        return [
            'cooks' => $cooks->items(),
            'total' => $cooks->total(),
            'per_page' => $cooks->perPage(),
            'current_page' => $cooks->currentPage(),
            'last_page' => $cooks->lastPage()
        ];
    }

    private function applySorting($query, array $filters): void
    {
        $sortBy = $filters['sort_by'] ?? 'distance';
        $sortOrder = $filters['sort_order'] ?? 'asc';

        match ($sortBy) {
            'rating' => $query->orderBy('rating_avg', $sortOrder),
            'price' => $query->orderBy('hourly_rate', $sortOrder),
            'popularity' => $query->orderByPopularity(),
            'distance' => null, // Already handled in spatial query
            default => $query->latest()
        };
    }
}
