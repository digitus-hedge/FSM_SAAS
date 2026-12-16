<?php

namespace App\Services\Dashboard;

use App\Models\ServiceRequest;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The Front Desk dashboard (Role-Dashboards spec 5.3). Every list is narrowed to the requests the user raised (spec D3);
 * "today's calls" is the one company-wide number (blueprint 7.9a): the requests any front desk user raised today.
 * Phase 1 builds today's calls, new requests today and my open requests; phase 2 adds the rest.
 */
class FrontDeskBoard
{
    public function build(Tenant $tenant, User $user, DashboardRange $range): array
    {
        $tid = $tenant->id;
        $tz  = $range->tz;
        $dayStart = Carbon::now($tz)->startOfDay();
        $dayEnd   = Carbon::now($tz)->endOfDay();

        $deskIds = DB::table('users')->join('roles', 'roles.id', '=', 'users.role_id')
            ->where('users.tenant_id', $tid)->where('roles.code', 'front_desk')->select('users.id');

        $mine = fn () => SlaFigures::requests($tid)->where('created_by_user_id', $user->id);

        $todaysCalls = SlaFigures::requests($tid)->whereIn('created_by_user_id', $deskIds)->whereBetween('created_at', [$dayStart, $dayEnd])->count();
        $newToday    = $mine()->whereBetween('created_at', [$dayStart, $dayEnd])->count();

        $open = $mine()->whereIn('status', CompanyBoard::OPEN_STATUSES);
        $counts = (clone $open)->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status')->all();
        $byStatus = collect(CompanyBoard::OPEN_STATUSES)->map(fn ($s) => ['status' => $s, 'label' => ServiceRequest::STATUSES[$s], 'count' => (int) ($counts[$s] ?? 0)])
            ->filter(fn ($r) => $r['count'] > 0)->values()->all();
        $oldest = (clone $open)->with('client:id,name')->orderBy('created_at')->limit(5)->get()
            ->map(fn ($r) => ['id' => $r->id, 'number' => $r->sr_number, 'title' => $r->title, 'client' => $r->client?->name, 'status' => ServiceRequest::STATUSES[$r->status] ?? $r->status,
                'age' => $r->created_at?->diffForHumans()])->all();

        return [
            'todays_calls' => $todaysCalls,
            'new_today'    => $newToday,
            'open_total'   => array_sum(array_column($byStatus, 'count')),
            'by_status'    => $byStatus,
            'oldest'       => $oldest,
        ];
    }
}
