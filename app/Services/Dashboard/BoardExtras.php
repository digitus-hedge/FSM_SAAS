<?php

namespace App\Services\Dashboard;

use App\Models\Client;
use App\Models\Tenant;
use App\Services\Billing\AgingReport;
use App\Services\Currency\Money;
use App\Services\Dispatch\TechnicianSuggester;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** The extra dashboard cards: technician board, request heatmap, ageing summary, work share. Everything is read from the database, company by company. */
class BoardExtras
{
    /** Day (Mon=0) by two-hour slot from 6:00 to 20:00 for the requests created in the range, in the company's time zone. */
    public function heatmap(int $tid, string $tz, Carbon $from, Carbon $to): array
    {
        $slots = [6, 8, 10, 12, 14, 16, 18];
        $grid  = array_fill(0, 7, array_fill(0, count($slots), 0));
        $rows  = SlaFigures::requests($tid)->whereBetween('created_at', [$from, $to])->pluck('created_at');
        $total = 0;
        foreach ($rows as $c) {
            $l = Carbon::parse($c)->setTimezone($tz);
            $h = (int) $l->format('G');
            $i = (int) floor(($h - 6) / 2);
            if ($h < 6 || $i >= count($slots)) {
                continue;
            }
            $grid[($l->dayOfWeekIso - 1)][$i]++;
            $total++;
        }
        $best = null;
        foreach ($grid as $d => $r) {
            foreach ($r as $i => $n) {
                if ($n > 0 && ($best === null || $n > $best[2])) {
                    $best = [$d, $i, $n];
                }
            }
        }
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $fmt  = fn (int $h) => Carbon::createFromTime($h % 24)->format('g a');

        return [
            'slots' => array_map($fmt, $slots), 'grid' => $grid, 'max' => max(1, max(array_map('max', $grid))), 'total' => $total,
            'busiest' => $best ? $days[$best[0]] . ', ' . $fmt($slots[$best[1]]) . ' – ' . $fmt($slots[$best[1]] + 2) : null,
        ];
    }

    /** Open balances by days past due, base currency, plus the oldest unpaid invoice. Null when nothing is open. */
    public function ageing(Tenant $tenant): ?array
    {
        $inv = app(AgingReport::class)->invoices($tenant);
        if ($inv->isEmpty()) {
            return null;
        }
        $base = $tenant->base_currency;
        $sum  = array_fill_keys(array_keys(AgingReport::BANDS), '0');
        foreach ($inv as $i) {
            $sum[$i->band] = bcadd($sum[$i->band], (string) $i->base_balance, 3);
        }
        $old = $inv->sortByDesc('days_past_due')->first();
        $max = max(array_map('floatval', $sum)) ?: 1;

        return [
            'bands'  => collect(AgingReport::BANDS)->map(fn ($label, $k) => ['key' => $k, 'label' => $label, 'amount' => Money::round($sum[$k], $base), 'pct' => round((float) $sum[$k] / $max * 100)])->values()->all(),
            'oldest' => ['number' => $old->invoice_number, 'days' => max(0, (int) $old->days_past_due), 'id' => $old->id],
            'currency' => $base,
        ];
    }

    /** Each technician now: status, the request in hand with progress to its due time, the next job today. */
    public function technicians(Tenant $tenant, string $tz): array
    {
        $tid   = $tenant->id;
        $techs = app(TechnicianSuggester::class)->candidates($tid);
        if ($techs->isEmpty()) {
            return [];
        }
        $now  = Carbon::now();
        $jobs = SlaFigures::requests($tid)->whereIn('assigned_tech_user_id', $techs->pluck('id'))->whereIn('status', TechnicianSuggester::OPEN_STATUSES)
            ->orderBy('scheduled_eta_at')->get(['id', 'sr_number', 'title', 'status', 'assigned_tech_user_id', 'scheduled_eta_at', 'first_punch_in_at', 'sla_resolution_due_at', 'created_at'])
            ->groupBy('assigned_tech_user_id');

        return $techs->map(function ($t) use ($jobs, $now, $tz) {
            $mine = $jobs[$t->id] ?? collect();
            $cur  = $mine->firstWhere('status', 'in_progress') ?? $mine->first();
            $next = $mine->where('id', '!=', $cur?->id)->first(fn ($j) => $j->scheduled_eta_at);
            $due  = $cur?->sla_resolution_due_at ? Carbon::parse($cur->sla_resolution_due_at) : null;
            $over = $due && $due->lt($now);
            $pct  = 0;
            if ($cur && $due) {
                $start = Carbon::parse($cur->first_punch_in_at ?? $cur->created_at);
                $pct   = $over ? 100 : (int) max(4, min(100, $start->diffInSeconds($now) / max(1, $start->diffInSeconds($due)) * 100));
            }

            return [
                'id' => $t->id, 'name' => $t->name,
                'state' => ! $cur ? 'Free' : ($over ? 'Overdue' : ($cur->status === 'in_progress' ? 'On site' : 'Scheduled')),
                'tone' => ! $cur ? 'ok' : ($over ? 'red' : ($cur->status === 'in_progress' ? 'amber' : 'dim')),
                'sr' => $cur ? ['id' => $cur->id, 'number' => $cur->sr_number, 'title' => $cur->title,
                    'when' => $over ? $due->diffForHumans($now, ['parts' => 1, 'syntax' => Carbon::DIFF_ABSOLUTE]) . ' over SLA'
                        : ($cur->scheduled_eta_at ? 'Arrives ' . Carbon::parse($cur->scheduled_eta_at)->setTimezone($tz)->format('g:i a') : null)] : null,
                'pct' => $pct,
                'next' => $next ? $next->sr_number . ', ' . Carbon::parse($next->scheduled_eta_at)->setTimezone($tz)->format('D g:i a') : null,
            ];
        })->sortByDesc(fn ($r) => $r['sr'] ? 1 : 0)->values()->take(8)->all();
    }

    /** Work minutes of requests completed in the range, as a share of the scheduled hours, per technician. */
    public function utilisation(Tenant $tenant, string $tz, Carbon $from, Carbon $to): array
    {
        $tid   = $tenant->id;
        $techs = app(TechnicianSuggester::class)->candidates($tid);
        if ($techs->isEmpty()) {
            return [];
        }
        $days = max(1, (int) $from->copy()->startOfDay()->diffInDays($to->copy()->endOfDay()));
        $work = SlaFigures::requests($tid)->whereIn('assigned_tech_user_id', $techs->pluck('id'))->where('status', 'completed')
            ->whereBetween('completed_at', [$from, $to])->selectRaw('assigned_tech_user_id, SUM(total_work_minutes) m')->groupBy('assigned_tech_user_id')->pluck('m', 'assigned_tech_user_id');

        return $techs->map(function ($t) use ($work, $days) {
            $cap = max(1, (int) ($t->daily_capacity_minutes ?: 480)) * $days * 5 / 7;
            $m   = (int) ($work[$t->id] ?? 0);

            return ['name' => $t->name, 'hours' => round($m / 60, 1), 'pct' => (int) min(100, round($m / $cap * 100))];
        })->filter(fn ($r) => $r['hours'] > 0)->sortByDesc('pct')->values()->take(6)->all();
    }

    /** Top clients with their request count and, when the viewer sees money, the invoiced base total in the range. */
    public function clientsWithMoney(int $tid, array $clients, Carbon $from, Carbon $to, bool $money): array
    {
        if (! $money || ! $clients) {
            return $clients;
        }
        $tot = DB::table('invoices')->where('tenant_id', $tid)->whereIn('client_id', array_column($clients, 'id'))
            ->whereIn('status', ['sent', 'partially_paid', 'paid', 'overdue'])->whereBetween('created_at', [$from, $to])
            ->selectRaw('client_id, SUM(total * exchange_rate) t')->groupBy('client_id')->pluck('t', 'client_id');
        foreach ($clients as &$c) {
            if (isset($tot[$c['id']])) {
                $c['revenue'] = (float) $tot[$c['id']];
            }
        }

        return $clients;
    }
}
