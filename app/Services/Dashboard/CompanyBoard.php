<?php

namespace App\Services\Dashboard;

use App\Models\Client;
use App\Models\Contract;
use App\Models\DispatchSetting;
use App\Models\ServiceRequest;
use App\Models\Tenant;
use App\Models\TenantUsageCounter;
use App\Models\User;
use App\Services\Billing\BaseCurrencyFigures;
use App\Services\Dispatch\TechnicianSuggester;
use App\Services\Permissions\PermissionLevel;
use App\Services\Reports\Figures;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The Company Admin and Operations Manager dashboard (Role-Dashboards spec 5.1). Everything that is not a live queue count is
 * built here as plain arrays, so the controller can keep it 60 seconds. `needsAction()` and `unassigned()` are read live
 * (spec D13): they sit beside action buttons and must drop the moment someone acts.
 */
class CompanyBoard
{
    public const OPEN_STATUSES = ['pending', 'quoted', 'approved', 'assigned', 'in_progress', 'pending_review', 'awaiting_invoice', 'rework'];
    public const PRIORITIES    = ['emergency', 'critical', 'high', 'medium', 'low'];

    public function __construct(private BaseCurrencyFigures $money, private Figures $figures, private MoneyBoard $moneyBoard) {}

    /** Pending approval, contract choice and QC review, as of now. Not date-filtered (spec F6). */
    public function needsAction(int $tenantId): array
    {
        $r = SlaFigures::requests($tenantId);
        $notChoice = fn ($q) => $q->where(fn ($w) => $w->whereNull('contract_choice_pending')->orWhere('contract_choice_pending', false));

        $toApprove = $notChoice((clone $r)->where('status', 'pending')->whereNull('quote_requested_at'))->count();
        $choice    = (clone $r)->where('status', 'pending')->where('contract_choice_pending', true)->count();
        $toReview  = (clone $r)->where('status', 'pending_review')->count();

        return ['to_approve' => $toApprove, 'contract_choice' => $choice, 'to_review' => $toReview, 'total' => $toApprove + $choice + $toReview];
    }

    public function unassigned(int $tenantId): int
    {
        return SlaFigures::requests($tenantId)->where('status', 'approved')->whereNull('assigned_tech_user_id')
            ->where(fn ($w) => $w->whereNull('is_master_sr')->orWhere('is_master_sr', false))->count();
    }

    public function build(Tenant $tenant, User $user, DashboardRange $range): array
    {
        $tid = $tenant->id;
        $tz  = $range->tz;
        [$from, $to] = [$range->from, $range->to];
        [$pFrom, $pTo] = $range->previous();
        $sla = new SlaFigures($tid);
        $req = fn () => SlaFigures::requests($tid);

        // ── Flow: created and completed, with the change against the previous period
        $fmt = fn (Carbon $c) => $c->copy()->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
        [$f, $t2, $pf, $pt] = [$fmt($from), $fmt($to), $fmt($pFrom), $fmt($pTo)];
        $c = $req()->where('created_at', '>=', $pf)->where('created_at', '<=', $t2)->selectRaw(
            'COALESCE(SUM(created_at >= ?), 0) as cur, COALESCE(SUM(created_at <= ?), 0) as prev, COALESCE(SUM(created_at >= ? AND status NOT IN (\'completed\', \'cancelled\')), 0) as still_open',
            [$f, $pt, $f])->toBase()->first();
        $d = $req()->where('status', 'completed')->where('completed_at', '>=', $pf)->where('completed_at', '<=', $t2)->selectRaw(
            'COALESCE(SUM(completed_at >= ?), 0) as cur, COALESCE(SUM(completed_at <= ?), 0) as prev', [$f, $pt])->toBase()->first();
        [$created, $createdPrev, $stillOpen] = [(int) $c->cur, (int) $c->prev, (int) $c->still_open];
        [$completed, $completedPrev]         = [(int) $d->cur, (int) $d->prev];

        // ── Now: open requests by status (Pending is open)
        $counts   = $req()->whereIn('status', self::OPEN_STATUSES)->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status')->all();
        $byStatus = collect(self::OPEN_STATUSES)->map(fn ($s) => ['status' => $s, 'label' => ServiceRequest::STATUSES[$s], 'count' => (int) ($counts[$s] ?? 0)])
            ->filter(fn ($r) => $r['count'] > 0)->values()->all();

        // ── SLA
        $resolution     = $sla->resolution($from, $to);
        $resolutionPrev = $sla->resolution($pFrom, $pTo);
        $response       = $sla->response($from, $to);
        $byPriority     = $sla->byPriority($from, $to, self::PRIORITIES);
        $times          = $sla->times($from, $to);
        $responsePrev   = $sla->responseTimes($pFrom, $pTo);
        $dayStart       = Carbon::now($tz)->startOfDay();
        $dayEnd         = Carbon::now($tz)->endOfDay();

        // ── Quality
        $ftf     = $this->figures->firstTimeFix($tenant, Carbon::parse($from->toDateString()), Carbon::parse($to->toDateString()));
        $ftfPrev = $this->figures->firstTimeFix($tenant, Carbon::parse($pFrom->toDateString()), Carbon::parse($pTo->toDateString()));
        $rework  = (int) DB::table('sr_status_history')->where('tenant_id', $tid)->where('to_status', 'rework')
            ->whereBetween('created_at', [$from, $to])->distinct()->count('service_request_id');

        $board = [
            'created'       => $created,
            'completed'     => $completed,
            'still_open'    => $stillOpen,
            'completion'    => $created > 0 ? round($completed / $created * 100, 1) : null,
            'deltas'        => [
                'created'    => self::delta($created, $createdPrev),
                'completed'  => self::delta($completed, $completedPrev),
                'sla'        => ($resolution && $resolutionPrev) ? self::delta($resolution['percent'], $resolutionPrev['percent'], true) : null,
                'first_fix'  => ($ftf && $ftfPrev) ? self::delta($ftf['percent'], $ftfPrev['percent'], true) : null,
                'response'   => ($times['response'] && $responsePrev) ? self::delta($times['response']['median'], $responsePrev['median'], false, true) : null,
            ],
            'by_status'     => $byStatus,
            'open_total'    => array_sum(array_column($byStatus, 'count')),
            'sla_resolution' => $resolution,
            'sla_response'  => $response,
            'sla_by_priority' => $byPriority,
            'at_risk'       => $sla->atRiskCount(),
            'breached_today' => $sla->breachedBetweenCount($dayStart, $dayEnd),
            'times'         => $times,
            'first_time_fix' => $ftf,
            'rework'        => $rework,
            'feedback'      => $this->feedback($tid, $from, $to),
            'workload'      => $this->workload($tenant, $dayStart, $dayEnd),
            'trend'         => $this->trend($tid, $tz),
        ];

        // ── Cards that have a plan or permission rule (spec 3.3)
        // The B8 figures are the same for everyone in the company, so one user's load serves the next for the same 60 seconds.
        $board['figures'] = ($tenant->hasFeature('reports_full') && PermissionLevel::canView($user, 'dashboard.company'))
            ? Cache::remember("dashboard:{$tid}:figures:" . $range->cacheKey(), DashboardCache::SECONDS,
                fn () => $this->figures->all($tenant, Carbon::parse($from->toDateString()), Carbon::parse($to->toDateString())))
            : null;

        $board['money'] = DashboardAccess::seesMoneyCards($user) ? $this->money->forPeriod($tenant, $from, $to) : null;
        // Revenue chart, quote win rate, request-to-payment funnel and revenue leakage: same audience as the money cards.
        $board['money_board'] = $board['money'] ? $this->moneyBoard->build($tenant, $range) : null;

        $x = new BoardExtras();
        $board['heatmap']      = $x->heatmap($tid, $tz, $from, $to);
        $board['technicians']  = $x->technicians($tenant, $tz);
        $board['utilisation']  = $x->utilisation($tenant, $tz, $from, $to);
        $board['ageing']       = $board['money'] ? $x->ageing($tenant) : null;

        if (DashboardAccess::isCompanyAdmin($user)) {
            $board['top_clients']         = $x->clientsWithMoney($tid, $this->topClients($tid, $from, $to), $from, $to, (bool) $board['money']);
            $board['contracts_expiring']  = $tenant->hasFeature('contracts') ? $this->contractsExpiring($tid, $tz) : null;
            $board['usage']               = $this->usage($tenant);
        }

        return $board;
    }

    private function feedback(int $tid, Carbon $from, Carbon $to): ?array
    {
        $r = SlaFigures::requests($tid)->where('status', 'completed')->whereBetween('completed_at', [$from, $to])
            ->where(fn ($q) => $q->whereNotNull('client_star_rating')->orWhereNotNull('client_nps_score'))
            ->selectRaw('COUNT(client_star_rating) as stars_n, AVG(client_star_rating) as stars_avg, COUNT(client_nps_score) as nps_n, '
                . 'COALESCE(SUM(client_nps_score >= 9), 0) as promoters, COALESCE(SUM(client_nps_score <= 6), 0) as detractors')->toBase()->first();
        if (! $r || ((int) $r->stars_n + (int) $r->nps_n) === 0) {
            return null;
        }

        return [
            'stars'       => (int) $r->stars_n > 0 ? round((float) $r->stars_avg, 1) : null,
            'stars_count' => (int) $r->stars_n,
            'nps'         => (int) $r->nps_n > 0 ? (int) round(((int) $r->promoters - (int) $r->detractors) / (int) $r->nps_n * 100) : null,
            'nps_count'   => (int) $r->nps_n,
        ];
    }

    /** Booked minutes today (jobs with an arrival time today x the dispatch job length) against each technician's daily capacity. */
    private function workload(Tenant $tenant, Carbon $dayStart, Carbon $dayEnd): array
    {
        $tid   = $tenant->id;
        $suggester = app(TechnicianSuggester::class);
        $techs = $suggester->candidates($tid);
        if ($techs->isEmpty()) {
            return [];
        }
        $settings = DispatchSetting::forTenant($tid);
        $jobMin   = max(1, (int) $settings->job_minutes);
        $jobs = SlaFigures::requests($tid)->whereIn('assigned_tech_user_id', $techs->pluck('id'))->whereIn('status', TechnicianSuggester::OPEN_STATUSES)
            ->whereBetween('scheduled_eta_at', [$dayStart, $dayEnd])->selectRaw('assigned_tech_user_id, COUNT(*) as n')->groupBy('assigned_tech_user_id')->pluck('n', 'assigned_tech_user_id');

        return $techs->map(function ($t) use ($jobs, $jobMin, $settings) {
            $n   = (int) ($jobs[$t->id] ?? 0);
            $cap = max(1, (int) ($t->daily_capacity_minutes ?: 480));
            $pct = round($n * $jobMin / $cap * 100, 1);

            return ['id' => $t->id, 'name' => $t->name, 'jobs' => $n, 'percent' => $pct, 'band' => TechnicianSuggester::band($pct, $settings)];
        })->sortByDesc('percent')->values()->all();
    }

    private function topClients(int $tid, Carbon $from, Carbon $to): array
    {
        $rows = SlaFigures::requests($tid)->whereBetween('created_at', [$from, $to])->whereNotNull('client_id')
            ->selectRaw('client_id, COUNT(*) as n')->groupBy('client_id')->orderByDesc('n')->limit(5)->get();
        $names = Client::withoutGlobalScopes()->where('tenant_id', $tid)->whereIn('id', $rows->pluck('client_id'))->pluck('name', 'id');

        return $rows->map(fn ($r) => ['id' => (int) $r->client_id, 'name' => $names[$r->client_id] ?? '—', 'count' => (int) $r->n])->all();
    }

    private function contractsExpiring(int $tid, string $tz): array
    {
        $today = Carbon::now($tz)->toDateString();
        $q = Contract::withoutGlobalScopes()->where('tenant_id', $tid)->whereIn('status', ['active', 'expiring_soon'])
            ->whereBetween('end_date', [$today, Carbon::now($tz)->addDays(90)->toDateString()]);

        return ['count' => (clone $q)->count(), 'next' => (clone $q)->orderBy('end_date')->limit(3)->get(['contract_number', 'end_date'])
            ->map(fn ($c) => ['number' => $c->contract_number, 'ends' => Carbon::parse($c->end_date)->format('j M Y')])->all()];
    }

    private function usage(Tenant $tenant): array
    {
        $now = Carbon::now($tenant->timezone ?: config('app.timezone'));
        $c = TenantUsageCounter::firstOrNew(['tenant_id' => $tenant->id, 'year' => (int) $now->format('Y'), 'month' => (int) $now->format('n')]);
        $plan = $tenant->plan;
        $rows = [
            ['label' => 'Users', 'used' => (float) $c->user_count, 'limit' => $plan?->user_limit, 'unit' => ''],
            ['label' => 'Requests this month', 'used' => (float) $c->requests_count, 'limit' => $plan?->requests_per_month_limit, 'unit' => ''],
            ['label' => 'File storage', 'used' => round($c->storage_bytes / (1024 ** 3), 2), 'limit' => $plan?->storage_gb_limit, 'unit' => ' GB'],
        ];

        return array_map(fn ($r) => $r + ['percent' => $c->percentOf($r['limit'], $r['used'])], $rows);
    }

    /**
     * Created and completed for the last 12 months and the last 12 ISO weeks, bucketed in the company's time zone (ignores the range).
     * Two queries: each sums 24 "between these two company-day boundaries" flags, so nothing is fetched row by row.
     * @return array{monthly: array, weekly: array}
     */
    private function trend(int $tid, string $tz): array
    {
        $appTz      = config('app.timezone');
        $monthStart = Carbon::now($tz)->startOfMonth()->subMonths(11);
        $weekStart  = Carbon::now($tz)->startOfWeek()->subWeeks(11);

        $months = []; $weeks = [];
        for ($i = 0; $i < 12; $i++) {
            $months[] = [$monthStart->copy()->addMonths($i), $monthStart->copy()->addMonths($i + 1)];
            $weeks[]  = [$weekStart->copy()->addWeeks($i), $weekStart->copy()->addWeeks($i + 1)];
        }
        $buckets = array_merge($months, $weeks);
        $fmt  = fn (Carbon $c) => $c->copy()->setTimezone($appTz)->format('Y-m-d H:i:s');
        $secs = fn (Carbon $c) => Carbon::parse($fmt($c), 'UTC')->timestamp + 62167219200;     // TO_SECONDS() of the stored (application zone) value
        $since = $monthStart->lt($weekStart) ? $monthStart : $weekStart;

        // The stored time is turned into one integer per row (TO_SECONDS), then compared with the 24 bucket edges: cheap and exact in any zone.
        $count = function (string $col, ?string $status) use ($tid, $buckets, $secs, $fmt, $since) {
            $sum = []; $bind = [];
            foreach ($buckets as $i => [$a, $b]) {
                $sum[] = "COALESCE(SUM(ts >= {$secs($a)} AND ts < {$secs($b)}), 0) AS b{$i}";
            }
            $bind = [$tid, $fmt($since)];
            $row = (array) (DB::selectOne(
                'SELECT ' . implode(', ', $sum) . " FROM (SELECT TO_SECONDS({$col}) AS ts FROM service_requests WHERE tenant_id = ? AND deleted_at IS NULL AND {$col} >= ?"
                . ($status ? " AND status = '{$status}'" : '') . ') x',
                $bind
            ) ?? []);

            return array_map(fn ($i) => (int) ($row["b{$i}"] ?? 0), array_keys($buckets));
        };
        $created = $count('created_at', null);
        $done    = $count('completed_at', 'completed');

        $monthly = ['labels' => [], 'full' => [], 'created' => [], 'completed' => []];
        $weekly  = ['labels' => [], 'full' => [], 'created' => [], 'completed' => []];
        for ($i = 0; $i < 12; $i++) {
            $m = $months[$i][0];
            $monthly['labels'][] = mb_substr($m->format('M'), 0, 1);
            $monthly['full'][] = $m->format('M Y');
            $monthly['created'][] = $created[$i];
            $monthly['completed'][] = $done[$i];
            $w = $weeks[$i][0];
            $weekly['labels'][] = 'W' . $w->isoWeek();
            $weekly['full'][] = 'Week of ' . $w->format('j M');
            $weekly['created'][] = $created[12 + $i];
            $weekly['completed'][] = $done[12 + $i];
        }

        return ['monthly' => $monthly, 'weekly' => $weekly];
    }

    /** Change badge: null when there is nothing to compare or nothing changed (spec F4: never a made-up percentage). */
    public static function delta(int|float $current, int|float $previous, bool $points = false, bool $lowerIsBetter = false): ?array
    {
        if ($points) {
            $diff = round($current - $previous, 1);
        } else {
            if ($previous <= 0) return null;
            $diff = round((($current - $previous) / $previous) * 100, 1);
        }
        if ($diff == 0.0) return null;
        $up = $diff > 0;

        return ['text' => abs($diff) . ($points ? ' pts' : '%'), 'up' => $up, 'good' => $lowerIsBetter ? ! $up : $up];
    }
}
