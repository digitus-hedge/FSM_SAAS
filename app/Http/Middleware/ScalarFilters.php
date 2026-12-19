<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * List pages read their filters as single values. A filter sent as a list (?q[]=x) made them fail with a server error,
 * so on a GET request a list in one of these names is dropped and the page shows as if the filter was not set.
 */
class ScalarFilters
{
    private const KEYS = [
        'q', 'status', 'priority', 'client_id', 'contract_id', 'site_id', 'type', 'location', 'range', 'start', 'end', 'month',
        'tab', 'stage', 'choice', 'overdue', 'per_page', 'sort', 'dir', 'category_id', 'technician_id', 'asset_id', 'page',
    ];

    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            foreach (self::KEYS as $key) {
                if (is_array($request->query->all()[$key] ?? null)) {
                    $request->query->remove($key);
                }
            }
        }

        return $next($request);
    }
}
