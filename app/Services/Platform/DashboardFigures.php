<?php

namespace App\Services\Platform;

use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The figures of the platform console dashboard. Real data only: a figure the app has no source for (revenue, payments, support tickets,
 * uptime) is not worked out here, and the view shows "No data yet" for it. Reads across all companies (no company is set on /admin).
 */
class DashboardFigures
{
    public const RANGES = ['today' => 'Today', '7d' => '7 days', '30d' => '30 days', 'year' => 'This year'];

    public function __construct(public readonly string $range = '30d')
    {
    }

    public static function range(?string $r): string
    {
        return array_key_exists((string) $r, self::RANGES) ? (string) $r : '30d';
    }

    public function since(): Carbon
    {
        return match ($this->range) {
            'today' => now()->startOfDay(),
            '7d'    => now()->subDays(7)->startOfDay(),
            'year'  => now()->startOfYear(),
            default => now()->subDays(30)->startOfDay(),
        };
    }

    public function tenants(): array
    {
        $all = Tenant::query()->get(['id', 'name', 'slug', 'status', 'plan_id', 'trial_ends_on', 'created_at', 'suspended_at']);

        return [
            'total'      => $all->count(),
            'active'     => $all->where('status', 'active')->count(),
            'suspended'  => $all->where('status', 'suspended')->count(),
            'new'        => $all->filter(fn ($t) => $t->created_at && $t->created_at->gte($this->since()))->count(),
            'trials'     => $all->filter(fn ($t) => $t->status === 'active' && $t->trial_ends_on && $t->trial_ends_on->between(now()->startOfDay(), now()->addDays(7)->endOfDay()))->count(),
            'suspended30' => $all->filter(fn ($t) => $t->suspended_at && $t->suspended_at->gte(now()->subDays(30)))->count(),
            'rows'       => $all,
        ];
    }

    public function activeUsers(): int
    {
        return (int) DB::table('users')
            ->join('tenants', 'tenants.id', '=', 'users.tenant_id')
            ->where('tenants.status', 'active')->whereNull('tenants.deleted_at')
            ->whereNull('users.deactivated_at')
            ->count();
    }

    /** @return array<int,array{name:string,count:int,color:string}> */
    public function byPlan(): array
    {
        $colors = ['#CCDBFA', '#8FA8F0', '#1B1A18', '#B8A6F4', '#9AD7B6', '#F2B33D'];
        $rows = DB::table('tenants')->leftJoin('plans', 'plans.id', '=', 'tenants.plan_id')
            ->whereNull('tenants.deleted_at')
            ->selectRaw('coalesce(plans.name, ?) as name, count(*) as c', ['No plan'])
            ->groupBy('plans.name')->orderByDesc('c')->get();

        return $rows->values()->map(fn ($r, $i) => ['name' => $r->name, 'count' => (int) $r->c, 'color' => $colors[$i % count($colors)]])->all();
    }

    /** Requests created in the last 30 days for all companies, one value for each day. @return array{labels:array,values:array,total:int} */
    public function requestsPerDay(): array
    {
        $from = now()->subDays(29)->startOfDay();
        $rows = DB::table('service_requests')->where('created_at', '>=', $from)
            ->selectRaw('date(created_at) as d, count(*) as c')->groupBy('d')->pluck('c', 'd');
        $labels = [];
        $values = [];
        for ($i = 0; $i < 30; $i++) {
            $day = $from->copy()->addDays($i);
            $labels[] = $day->format('j M');
            $values[] = (int) ($rows[$day->toDateString()] ?? 0);
        }

        return ['labels' => $labels, 'values' => $values, 'total' => array_sum($values)];
    }

    /**
     * This month's usage against each plan's limits. Each company counts by its most used limit.
     * @return array{rows:array,near:int}
     */
    public function limits(): array
    {
        $rows = DB::table('tenant_usage_counters as u')
            ->join('tenants as t', 't.id', '=', 'u.tenant_id')
            ->leftJoin('plans as p', 'p.id', '=', 't.plan_id')
            ->where('u.year', now()->year)->where('u.month', now()->month)
            ->whereNull('t.deleted_at')
            ->get(['t.name', 'u.user_count', 'u.requests_count', 'u.storage_bytes', 'p.user_limit', 'p.requests_per_month_limit', 'p.storage_gb_limit']);

        $out = [];
        foreach ($rows as $r) {
            $best = null;
            foreach ([
                ['users', (int) $r->user_count, $r->user_limit],
                ['requests', (int) $r->requests_count, $r->requests_per_month_limit],
                ['storage', $r->storage_bytes / (1024 ** 3), $r->storage_gb_limit],
            ] as [$what, $used, $limit]) {
                if (! $limit) {
                    continue;
                }
                $pct = round($used / $limit * 100);
                if ($best === null || $pct > $best['pct']) {
                    $best = ['name' => $r->name, 'what' => $what, 'pct' => (int) $pct];
                }
            }
            if ($best) {
                $out[] = $best;
            }
        }
        usort($out, fn ($a, $b) => $b['pct'] <=> $a['pct']);

        return ['rows' => array_slice($out, 0, 5), 'near' => count(array_filter($out, fn ($x) => $x['pct'] >= 80))];
    }

    /** Failed jobs, the waiting queue and the database size. */
    public function health(): array
    {
        $oldest = DB::table('jobs')->min('created_at');
        $size = DB::selectOne('select coalesce(sum(data_length + index_length),0) as b from information_schema.tables where table_schema = database()');

        return [
            'failed'  => (int) DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count(),
            'waiting' => (int) DB::table('jobs')->count(),
            'delay'   => $oldest ? max(0, now()->timestamp - (int) $oldest) : 0,
            'db_mb'   => round(((float) $size->b) / 1048576),
        ];
    }

    /** Platform events: rows without a company, and company status, invitation and support-session rows. */
    public static function eventsQuery()
    {
        return DB::table('activity_logs')->where(function ($q) {
            $q->whereNull('tenant_id')->orWhere('action', 'like', 'company.%')->orWhere('action', 'like', 'tenant.%')->orWhere('action', 'like', 'impersonation.%');
        })->orderByDesc('id');
    }

    /** Turns audit rows into display rows. */
    public static function eventRows($rows): array
    {
        $names = Tenant::query()->whereIn('id', collect($rows)->pluck('tenant_id')->filter()->unique())->pluck('name', 'id');

        return collect($rows)->map(function ($r) use ($names) {
            $when = Carbon::parse($r->created_at);

            return [
                'when'   => $when->isToday() ? $when->format('g:i a') : ($when->isYesterday() ? 'Yesterday' : $when->format('j M')),
                'full'   => $when->format('j M Y, g:i a'),
                'who'    => $r->tenant_id ? ($names[$r->tenant_id] ?? 'Workspace') : 'Platform',
                'what'   => ucfirst(str_replace(['.', '_'], ' ', $r->action)),
                'actor'  => $r->actor_name ?: ucfirst(str_replace('_', ' ', $r->actor_type)),
            ];
        })->all();
    }
}
