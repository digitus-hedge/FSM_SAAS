<?php

namespace App\Services\Dispatch;

use App\Models\DispatchSetting;
use App\Models\ServiceRequest;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * A technician's accepted jobs must not overlap. One rule, used by the accept and reschedule screens of the field app:
 * a job clashes with a time when it starts less than one job length (dispatch setting job_minutes) away from it.
 * Only jobs this technician has accepted count (tech_accepted_at set, still open). The request being changed is left out.
 */
class ClashCheck
{
    public function jobLength(int $tenantId): int
    {
        return max(1, (int) DispatchSetting::forTenant($tenantId)->job_minutes);
    }

    /** The technician's accepted, open jobs, earliest first. */
    private function accepted(int $tenantId, int $techId, ?int $excludeSrId)
    {
        return ServiceRequest::withoutGlobalScopes()
            ->with('site:id,name')
            ->whereNull('deleted_at')
            ->where('tenant_id', $tenantId)
            ->where('assigned_tech_user_id', $techId)
            ->whereNotNull('tech_accepted_at')
            ->whereIn('status', TechnicianSuggester::OPEN_STATUSES)
            ->whereNotNull('scheduled_eta_at')
            ->when($excludeSrId, fn ($q) => $q->where('id', '!=', $excludeSrId))
            ->orderBy('scheduled_eta_at');
    }

    /** Accepted jobs that start within one job length of $at. */
    public function clashes(int $tenantId, int $techId, Carbon $at, ?int $excludeSrId = null): Collection
    {
        $gap = $this->jobLength($tenantId) - 1;

        return $this->accepted($tenantId, $techId, $excludeSrId)
            ->whereBetween('scheduled_eta_at', [$at->copy()->subMinutes($gap), $at->copy()->addMinutes($gap)])
            ->get();
    }

    /** The accepted jobs on the calendar day of $at (company time zone), each flagged when it clashes with $at. */
    public function dayJobs(int $tenantId, int $techId, Carbon $at, ?int $excludeSrId = null): Collection
    {
        $gap = $this->jobLength($tenantId) - 1;

        return $this->accepted($tenantId, $techId, $excludeSrId)
            ->whereBetween('scheduled_eta_at', [$at->copy()->startOfDay(), $at->copy()->endOfDay()])
            ->get()
            ->map(function (ServiceRequest $j) use ($at, $gap) {
                $eta = Carbon::parse($j->scheduled_eta_at);

                return [
                    'id'     => $j->id,
                    'number' => $j->sr_number,
                    'site'   => $j->site->name ?? '—',
                    'time'   => $eta->format('g:ia'),
                    'at'     => $eta->format('D, j M \a\t g:ia'),
                    'clash'  => $eta->betweenIncluded($at->copy()->subMinutes($gap), $at->copy()->addMinutes($gap)),
                ];
            });
    }

    /** The first time at or after $at with no clash (moves past each clashing job in turn). */
    public function nextFree(int $tenantId, int $techId, Carbon $at, ?int $excludeSrId = null): Carbon
    {
        $len  = $this->jobLength($tenantId);
        $free = $at->copy();

        for ($i = 0; $i < 30; $i++) {
            $hit = $this->clashes($tenantId, $techId, $free, $excludeSrId);
            if ($hit->isEmpty()) {
                break;
            }
            $free = Carbon::parse($hit->max('scheduled_eta_at'))->addMinutes($len);
        }

        return $free;
    }

    /** Plain arrays for flashing to the next page: number, site, time and the link that opens the job. */
    public function describe(Collection $clashes): array
    {
        return $clashes->map(fn (ServiceRequest $j) => [
            'number' => $j->sr_number,
            'site'   => $j->site->name ?? '—',
            'at'     => Carbon::parse($j->scheduled_eta_at)->format('D, j M \a\t g:ia'),
            'url'    => route('technician.jobs.show', $j) . '#reschedule',
        ])->values()->all();
    }
}
