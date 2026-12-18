<?php

namespace App\Services\Dashboard;

use App\Models\Tenant;
use App\Services\Currency\Money;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Extra money and conversion cards of the company dashboard (docs/specs/Role-Dashboards.md section 5.1, plus the 2026-12 dashboard redesign):
 * revenue by month and week, quote win rate, the request-to-payment funnel and revenue leakage.
 * Everything is in the company's base currency (invoices and payments use their stored base amounts) and built from existing columns only.
 * Plain arrays, so the controller can keep them 60 seconds (DashboardCache). Only shown to roles that see the money cards.
 */
class MoneyBoard
{
    private const PAST_APPROVAL = ['approved', 'assigned', 'in_progress', 'pending_review', 'awaiting_invoice', 'rework', 'completed'];

    /** Requests that are done but not invoiced yet, as of now. Read live: it sits beside an action button (spec D13). */
    public function notInvoiced(int $tenantId): int
    {
        return $this->requests($tenantId)->where('status', 'awaiting_invoice')->count();
    }

    public function build(Tenant $tenant, DashboardRange $range): array
    {
        $tid = $tenant->id;
        $base = strtoupper($tenant->base_currency ?: 'AED');
        $dec = Money::decimals($base);
        $fmt = fn ($v) => Money::format((string) $v, $base);

        return [
            'currency' => $base,
            'revenue'  => $this->revenue($tid, $range->tz, $dec),
            'quotes'   => $this->quoteWinRate($tid, $range),
            'funnel'   => $this->funnel($tid, $range),
            'leakage'  => $this->leakage($tid, $range, $fmt),
        ];
    }

    private function requests(int $tid)
    {
        return SlaFigures::requests($tid)->where(fn ($m) => $m->whereNull('is_master_sr')->orWhere('is_master_sr', false));
    }

    /**
     * Invoiced (issued, base total) and collected (received, not reversed, base amount) for the last 12 months and 12 ISO weeks, in company time.
     * Two queries; the rows are put into buckets here.
     * @return array{monthly: array, weekly: array}
     */
    private function revenue(int $tid, string $tz, int $dec): array
    {
        $appTz = config('app.timezone');
        $monthStart = Carbon::now($tz)->startOfMonth()->subMonths(11);
        $weekStart = Carbon::now($tz)->startOfWeek()->subWeeks(11);
        $since = ($monthStart->lt($weekStart) ? $monthStart : $weekStart)->copy()->setTimezone($appTz)->format('Y-m-d H:i:s');

        $inv = DB::table('invoices')->where('tenant_id', $tid)->whereNotIn('status', ['draft', 'void'])
            ->whereNotNull('issued_at')->where('issued_at', '>=', $since)->get(['issued_at', 'base_total']);
        $pay = DB::table('payments')->where('tenant_id', $tid)->whereNull('reversed_at')
            ->where('received_at', '>=', $since)->get(['received_at', 'base_amount']);

        $local = fn ($v) => Carbon::parse($v, $appTz)->setTimezone($tz);
        $series = function (string $mode) use ($inv, $pay, $local, $monthStart, $weekStart, $dec) {
            $n = 12;
            $labels = []; $full = [];
            $inved = array_fill(0, $n, 0.0); $coll = array_fill(0, $n, 0.0);
            for ($i = 0; $i < $n; $i++) {
                if ($mode === 'monthly') {
                    $m = $monthStart->copy()->addMonths($i);
                    $labels[] = $m->format('M'); $full[] = $m->format('M Y');
                } else {
                    $w = $weekStart->copy()->addWeeks($i);
                    $labels[] = 'W' . $w->isoWeek(); $full[] = 'Week of ' . $w->format('j M');
                }
            }
            $slot = function (Carbon $d) use ($mode, $monthStart, $weekStart): ?int {
                if ($mode === 'monthly') {
                    $i = ($d->year - $monthStart->year) * 12 + ($d->month - $monthStart->month);
                } else {
                    $i = (int) floor(($d->copy()->startOfDay()->getTimestamp() - $weekStart->getTimestamp()) / (7 * 86400));
                }

                return $i >= 0 && $i < 12 ? $i : null;
            };
            foreach ($inv as $r) {
                if (($i = $slot($local($r->issued_at))) !== null) $inved[$i] += (float) $r->base_total;
            }
            foreach ($pay as $r) {
                if (($i = $slot($local($r->received_at))) !== null) $coll[$i] += (float) $r->base_amount;
            }

            return [
                'labels' => $labels, 'full' => $full,
                'invoiced' => array_map(fn ($v) => round($v, $dec), $inved),
                'collected' => array_map(fn ($v) => round($v, $dec), $coll),
            ];
        };

        return ['monthly' => $series('monthly'), 'weekly' => $series('weekly')];
    }

    /** Quotes sent in the range that the client accepted, against the previous range. Null when no quote was sent (spec D15). */
    private function quoteWinRate(int $tid, DashboardRange $range): ?array
    {
        $count = function (Carbon $a, Carbon $b) use ($tid) {
            $r = DB::table('quotes')->where('tenant_id', $tid)->where('status', '!=', 'draft')->whereBetween('sent_at', [$a, $b])
                ->selectRaw("COUNT(*) sent, COALESCE(SUM(status = 'accepted'), 0) won")->first();

            return [(int) $r->sent, (int) $r->won];
        };
        [$sent, $won] = $count($range->from, $range->to);
        if ($sent === 0) {
            return null;
        }
        [$pFrom, $pTo] = $range->previous();
        [$pSent, $pWon] = $count($pFrom, $pTo);
        $pct = round($won / $sent * 100, 1);

        return [
            'sent' => $sent, 'won' => $won, 'percent' => $pct,
            'delta' => $pSent > 0 ? CompanyBoard::delta($pct, round($pWon / $pSent * 100, 1), true) : null,
        ];
    }

    /**
     * From request to payment: of the requests created in the range, how many were quoted, approved, completed, invoiced and paid.
     * Each step shows its share of the step before. Null when nothing was created.
     */
    private function funnel(int $tid, DashboardRange $range): ?array
    {
        $past = "'" . implode("','", self::PAST_APPROVAL) . "'";
        $r = $this->requests($tid)->whereBetween('created_at', [$range->from, $range->to])->selectRaw(
            "COUNT(*) created,
             COALESCE(SUM(EXISTS(SELECT 1 FROM quotes q WHERE q.tenant_id = service_requests.tenant_id AND q.service_request_id = service_requests.id AND q.status <> 'draft')), 0) quoted,
             COALESCE(SUM(status IN ({$past})), 0) approved,
             COALESCE(SUM(status IN ('awaiting_invoice', 'completed')), 0) completed,
             COALESCE(SUM(EXISTS(SELECT 1 FROM invoices i WHERE i.tenant_id = service_requests.tenant_id AND i.service_request_id = service_requests.id AND i.status NOT IN ('draft', 'void'))), 0) invoiced,
             COALESCE(SUM(EXISTS(SELECT 1 FROM invoices i WHERE i.tenant_id = service_requests.tenant_id AND i.service_request_id = service_requests.id AND i.status = 'paid')), 0) paid"
        )->toBase()->first();
        if (! $r || (int) $r->created === 0) {
            return null;
        }

        $steps = [['Created', (int) $r->created], ['Quoted', (int) $r->quoted], ['Approved', (int) $r->approved], ['Completed', (int) $r->completed], ['Invoiced', (int) $r->invoiced], ['Paid', (int) $r->paid]];
        $out = []; $drop = null; $worst = 101.0;
        foreach ($steps as $i => [$label, $n]) {
            $pct = $i === 0 ? null : ($steps[$i - 1][1] > 0 ? min(100, round($n / $steps[$i - 1][1] * 100)) : null);
            $out[] = ['label' => $label, 'count' => $n, 'pct' => $pct, 'width' => round($n / max(1, $steps[0][1]) * 100, 1)];
            if ($pct !== null && $pct < $worst) {
                $worst = $pct; $drop = $steps[$i - 1][0] . ' → ' . $label;
            }
        }

        return ['steps' => $out, 'end_to_end' => round($steps[5][1] / $steps[0][1] * 100), 'biggest_drop' => $drop];
    }

    /**
     * Work done but not yet paid for: requests waiting to be invoiced now (valued at their accepted quote, when there is one) and
     * quotes that expired in the range with no answer.
     */
    private function leakage(int $tid, DashboardRange $range, callable $fmt): array
    {
        $waiting = $this->requests($tid)->where('status', 'awaiting_invoice');
        $ids = (clone $waiting)->pluck('id');
        $waitingValue = $ids->isEmpty() ? 0 : (float) DB::table('quotes')->where('tenant_id', $tid)->where('status', 'accepted')
            ->whereIn('service_request_id', $ids)->sum('base_total');

        $exp = DB::table('quotes')->where('tenant_id', $tid)->where('status', 'expired')->whereBetween('expired_at', [$range->from, $range->to])
            ->selectRaw('COUNT(*) c, COALESCE(SUM(base_total), 0) v')->first();

        return [
            'not_invoiced' => ['count' => $ids->count(), 'value' => $fmt($waitingValue), 'has_value' => $waitingValue > 0],
            'expired'      => ['count' => (int) $exp->c, 'value' => $fmt((float) $exp->v)],
            'total'        => $fmt($waitingValue + (float) $exp->v),
            'has_any'      => $ids->count() > 0 || (int) $exp->c > 0,
        ];
    }
}
