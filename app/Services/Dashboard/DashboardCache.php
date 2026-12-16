<?php

namespace App\Services\Dashboard;

use Closure;
use Illuminate\Support\Facades\Cache;

/** Dashboards are kept 60 seconds (blueprint 7.9a, spec D13). The key holds the company, the user, the board and the range. */
class DashboardCache
{
    public const SECONDS = 60;

    public static function remember(int $tenantId, int $userId, string $board, DashboardRange $range, Closure $build): array
    {
        return Cache::remember(self::key($tenantId, $userId, $board, $range), self::SECONDS, $build);
    }

    public static function key(int $tenantId, int $userId, string $board, DashboardRange $range): string
    {
        return "dashboard:{$tenantId}:{$userId}:{$board}:" . $range->cacheKey();
    }
}
