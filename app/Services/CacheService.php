<?php

// Cache Service for Performance
namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

class CacheService
{
    /**
     * Cache frequently accessed cook data
     */
    public function cacheCookProfile(int $cookId, array $data): void
    {
        Cache::put("cook:profile:$cookId", $data, 3600); // 1 hour
    }

    /**
     * Get cached cook profile
     */
    public function getCachedCookProfile(int $cookId): ?array
    {
        return Cache::get("cook:profile:$cookId");
    }

    /**
     * Cache search results
     */
    public function cacheSearchResults(string $cacheKey, array $results): void
    {
        Cache::put($cacheKey, $results, 300); // 5 minutes
    }

    /**
     * Invalidate cook-related cache
     */
    public function invalidateCookCache(int $cookId): void
    {
        Cache::forget("cook:profile:$cookId");
        
        // Clear search cache patterns
        $searchKeys = Redis::keys("cooks:search:*");
        if (!empty($searchKeys)) {
            Redis::del($searchKeys);
        }
    }

    /**
     * Cache system configurations
     */
    public function cacheSystemConfigs(): void
    {
        $configs = \App\Models\SystemConfig::all()
            ->keyBy('key')
            ->map(fn($config) => $config->getTypedValue());

        Cache::put('system:configs', $configs, 3600);
    }

    /**
     * Get cached system config
     */
    public function getSystemConfig(string $key, $default = null)
    {
        $configs = Cache::get('system:configs', []);
        return $configs[$key] ?? $default;
    }
}

