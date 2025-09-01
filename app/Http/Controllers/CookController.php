<?php

// namespace App\Http\Controllers\Api\V1;
namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\CookSearchRequest;
use App\Http\Resources\CookResource;
use App\Models\Cook;
use App\Services\CookSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class CookController extends Controller
{
    public function __construct(
        private CookSearchService $searchService
    ) {}

    /**
     * Search and filter cooks with geo-location and smart caching
     */
    public function index(CookSearchRequest $request): JsonResponse
    {
        $filters = $request->validated();
        
        // Create cache key based on search parameters
        $cacheKey = 'cooks:search:' . md5(serialize($filters));
        
        $result = Cache::remember($cacheKey, 300, function () use ($filters) {
            return $this->searchService->search($filters);
        });

        return response()->json([
            'success' => true,
            'data' => CookResource::collection($result['cooks']),
            'meta' => [
                'total' => $result['total'],
                'per_page' => $result['per_page'],
                'current_page' => $result['current_page'],
                'search_radius_km' => $filters['radius'] ?? 10,
                'search_center' => [
                    'lat' => $filters['lat'] ?? null,
                    'lng' => $filters['lng'] ?? null
                ]
            ]
        ]);
    }

    /**
     * Get single cook profile with availability and reviews
     */
    public function show(Cook $cook): JsonResponse
    {
        // Load relationships efficiently
        $cook->load([
            'user:id,first_name,last_name,avatar_url',
            'reviews' => function ($query) {
                $query->visible()
                      ->latest()
                      ->limit(5)
                      ->with('reviewer:id,first_name,last_name,avatar_url');
            },
            'availabilitySlots' => function ($query) {
                $query->available()
                      ->where('start_at', '>=', now())
                      ->orderBy('start_at')
                      ->limit(20);
            }
        ]);

        return response()->json([
            'success' => true,
            'data' => new CookResource($cook)
        ]);
    }

    /**
     * Get cook's availability for specific date range
     */
    public function availability(Cook $cook, Request $request): JsonResponse
    {
        $request->validate([
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after:start_date',
        ]);

        $startDate = Carbon::parse($request->start_date);
        $endDate = Carbon::parse($request->end_date);

        $slots = $cook->availabilitySlots()
            ->available()
            ->whereBetween('start_at', [$startDate, $endDate])
            ->orderBy('start_at')
            ->get()
            ->map(function ($slot) {
                return [
                    'id' => $slot->id,
                    'start_at' => $slot->start_at->toISOString(),
                    'end_at' => $slot->end_at->toISOString(),
                    'is_recurring' => $slot->is_recurring,
                    'weekday' => $slot->weekday,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $slots
        ]);
    }
}