<?php

namespace App\Services\Dashboard;

use App\Models\ServiceRequest;
use Carbon\Carbon;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * The SLA figures of the dashboards (Role-Dashboards spec 5.1, D4 and D14) and the one definition of "at risk" and "breached"
 * that the request list filters share, so a tile and the list behind it always agree.
 *
 * Left out, as in `sla:check`: master requests (a trade has its own clock), requests with no clock, requests whose clock is paused,
 * and quoted, awaiting-invoice and cancelled ones.
 * `$narrow` lets a board narrow the requests (Team Lead, Technician, client) without this class knowing the role.
 */
class SlaFigures
{
    public const SKIPPED = ['quoted', 'completed', 'cancelled', 'awaiting_invoice'];

    public function __construct(private int $tenantId, private ?Closure $narrow = null) {}

    public static function requests(int $tenantId): Builder
    {
        return ServiceRequest::withoutGlobalScopes()->where('tenant_id', $tenantId)->whereNull('deleted_at');
    }

    private function base(): Builder
    {
        $q = self::requests($this->tenantId)
            ->whereNotNull('sla_clock_started_at')
            ->where(fn ($m) => $m->whereNull('is_master_sr')->orWhere('is_master_sr', false));

        return $this->narrow ? ($this->narrow)($q) ?? $q : $q;
    }

    /** Open, ticking requests (the ones an SLA can still be missed on). */
    public static function ticking(Builder $q): Builder
    {
        return $q->whereNotNull('sla_clock_started_at')->whereNull('sla_paused_at')->whereNull('completed_at')
            ->whereNotIn('status', self::SKIPPED)
            ->where(fn ($m) => $m->whereNull('is_master_sr')->orWhere('is_master_sr', false))
            ->where(fn ($m) => $m->whereNull('reopened_count')->orWhere('reopened_count', 0));
    }

    /** The 80 percent warning is out and the same target is not breached yet. */
    public static function atRisk(Builder $q): Builder
    {
        return self::ticking($q)->where(function ($w) {
            $w->where(fn ($r) => $r->whereNotNull('sla_resolution_warned_at')->where('sla_resolution_breached', false))
              ->orWhere(fn ($r) => $r->whereNotNull('sla_response_warned_at')->whereNull('first_punch_in_at')->where('sla_response_breached', false));
        });
    }

    /** A target is already missed (any day). */
    public static function breached(Builder $q): Builder
    {
        return self::ticking($q)->where(function ($w) {
            $w->where('sla_resolution_breached', true)
              ->orWhere(fn ($r) => $r->where('sla_response_breached', true)->whereNull('first_punch_in_at'));
        });
    }

    /** A target was missed at a due time inside [$a, $b]. */
    public static function breachedBetween(Builder $q, Carbon $a, Carbon $b): Builder
    {
        return self::ticking($q)->where(function ($w) use ($a, $b) {
            $w->where(fn ($r) => $r->where('sla_resolution_breached', true)->whereBetween('sla_resolution_due_at', [$a, $b]))
              ->orWhere(fn ($r) => $r->where('sla_response_breached', true)->whereNull('first_punch_in_at')->whereBetween('sla_response_due_at', [$a, $b]));
        });
    }

    public function atRiskCount(): int
    {
        return self::atRisk($this->base())->count();
    }

    public function breachedBetweenCount(Carbon $a, Carbon $b): int
    {
        return self::breachedBetween($this->base(), $a, $b)->count();
    }

    /**
     * Resolution target: completed in the range and finished by the due time, over completed with a due time plus open requests
     * already breached (blueprint 7.9). Null when there is nothing to divide by.
     * @return array{met: int, missed: int, total: int, percent: float}|null
     */
    public function resolution(Carbon $from, Carbon $to, ?string $priority = null): ?array
    {
        $done = $this->base()->where('status', 'completed')->whereBetween('completed_at', [$from, $to])->whereNotNull('sla_resolution_due_at')
            ->when($priority, fn ($q) => $q->where('priority', $priority))
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(completed_at <= sla_resolution_due_at), 0) as met')->toBase()->first();
        $open = self::ticking($this->base())->where('sla_resolution_breached', true)->whereNotNull('sla_resolution_due_at')
            ->when($priority, fn ($q) => $q->where('priority', $priority))->count();

        return self::result((int) $done->met, (int) $done->total + $open);
    }

    /** Response target: first punch-in in the range on or before the response due time, over those plus open requests already breached. */
    public function response(Carbon $from, Carbon $to): ?array
    {
        $in = $this->base()->whereNotNull('sla_response_due_at')->whereBetween('first_punch_in_at', [$from, $to])
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(first_punch_in_at <= sla_response_due_at), 0) as met')->toBase()->first();
        $open = self::ticking($this->base())->where('sla_response_breached', true)->whereNull('first_punch_in_at')->count();

        return self::result((int) $in->met, (int) $in->total + $open);
    }

    /**
     * The resolution figure for every priority, from two grouped queries.
     * @return array<string, array{met: int, missed: int, total: int, percent: float}|null>
     */
    public function byPriority(Carbon $from, Carbon $to, array $priorities): array
    {
        $done = $this->base()->where('status', 'completed')->whereBetween('completed_at', [$from, $to])->whereNotNull('sla_resolution_due_at')
            ->selectRaw('priority, COUNT(*) as total, SUM(completed_at <= sla_resolution_due_at) as met')->groupBy('priority')->get()->keyBy('priority');
        $open = self::ticking($this->base())->where('sla_resolution_breached', true)->whereNotNull('sla_resolution_due_at')
            ->selectRaw('priority, COUNT(*) as n')->groupBy('priority')->pluck('n', 'priority');

        $out = [];
        foreach ($priorities as $p) {
            $row = $done->get($p);
            $out[$p] = self::result((int) ($row->met ?? 0), (int) ($row->total ?? 0) + (int) ($open[$p] ?? 0));
        }

        return $out;
    }

    /** Response time only (median and average): what the change badge compares with the previous period. */
    public function responseTimes(Carbon $from, Carbon $to): ?array
    {
        $paused = 'GREATEST(0, TIMESTAMPDIFF(MINUTE, sla_clock_started_at, first_punch_in_at) - COALESCE(sla_paused_minutes, 0))';

        return self::stat($this->base()->whereNotNull('first_punch_in_at')->whereBetween('first_punch_in_at', [$from, $to])->selectRaw($paused . ' as m')->toBase()->pluck('m')->all());
    }

    /** Response, resolution and approval times as medians with the average beside them (spec D5, F7). @return array<string, array{median: int, average: int, count: int}|null> */
    public function times(Carbon $from, Carbon $to): array
    {
        $paused = 'GREATEST(0, TIMESTAMPDIFF(MINUTE, sla_clock_started_at, %s) - COALESCE(sla_paused_minutes, 0))';

        $response = $this->base()->whereNotNull('first_punch_in_at')->whereBetween('first_punch_in_at', [$from, $to])
            ->selectRaw(sprintf($paused, 'first_punch_in_at') . ' as m')->toBase()->pluck('m')->all();
        $resolution = $this->base()->where('status', 'completed')->whereBetween('completed_at', [$from, $to])->whereNotNull('qc_reviewed_at')
            ->selectRaw(sprintf($paused, 'qc_reviewed_at') . ' as m')->toBase()->pluck('m')->all();

        // Review time: creation to approval, from the first move to Approved in the status history (blueprint 7.9).
        $approvedAt = "(SELECT MIN(h.created_at) FROM sr_status_history h WHERE h.service_request_id = service_requests.id AND h.to_status = 'approved')";
        $reviewQ = self::requests($this->tenantId)->whereBetween('created_at', [$from, $to])->whereRaw("{$approvedAt} IS NOT NULL");
        $review = ($this->narrow ? ($this->narrow)($reviewQ) ?? $reviewQ : $reviewQ)
            ->selectRaw("GREATEST(0, TIMESTAMPDIFF(MINUTE, created_at, {$approvedAt})) as m")->toBase()->pluck('m')->all();

        return ['response' => self::stat($response), 'resolution' => self::stat($resolution), 'review' => self::stat($review)];
    }

    private static function result(int $met, int $total): ?array
    {
        return $total > 0 ? ['met' => $met, 'missed' => $total - $met, 'total' => $total, 'percent' => round($met / $total * 100, 1)] : null;
    }

    /** @param array<int, mixed> $minutes */
    public static function stat(array $minutes): ?array
    {
        $v = array_map('intval', $minutes);
        sort($v);
        $n = count($v);
        if ($n === 0) {
            return null;
        }
        $median = $n % 2 ? $v[intdiv($n, 2)] : (int) round(($v[$n / 2 - 1] + $v[$n / 2]) / 2);

        return ['median' => $median, 'average' => (int) round(array_sum($v) / $n), 'count' => $n];
    }
}
