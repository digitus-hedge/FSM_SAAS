<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\Billing\BaseCurrencyFigures;
use App\Services\Dashboard\CompanyBoard;
use App\Services\Dashboard\DashboardAccess;
use App\Services\Dashboard\DashboardCache;
use App\Services\Dashboard\DashboardFormat;
use App\Services\Dashboard\DashboardRange;
use App\Services\Dashboard\FrontDeskBoard;
use App\Services\Dashboard\MoneyBoard;
use App\Services\Permissions\PermissionLevel;
use Illuminate\Http\Request;

/**
 * The home page of every office role (docs/specs/Role-Dashboards.md). The board is chosen by permission (DashboardAccess), the range by
 * DashboardRange (company time), and each board's figures are kept 60 seconds (DashboardCache). Live queue counts are read on every load.
 */
class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $tenant = Tenant::current();
        abort_unless($tenant, 404);

        $user  = $request->user();
        $board = DashboardAccess::boardFor($user);
        abort_if($board === null, 403);

        // The portal and the Field View have their own homes.
        if ($board === 'client') {
            return redirect()->route('portal.dashboard');
        }
        if (in_array($board, ['team', 'technician'], true)) {
            return redirect()->route('technician.jobs.index');
        }

        $range = DashboardRange::fromRequest($request, $tenant);
        $cache = fn (callable $build) => DashboardCache::remember($tenant->id, $user->id, $board, $range, $build);

        return match ($board) {
            'company'    => $this->company($tenant, $user, $range, $cache),
            'finance'    => $this->finance($tenant, $range, $cache),
            'front_desk' => $this->frontDesk($tenant, $user, $range, $cache),
        };
    }

    private function company(Tenant $tenant, $user, DashboardRange $range, callable $cache)
    {
        $boards = app(CompanyBoard::class);
        $data   = $cache(fn () => $boards->build($tenant, $user, $range));

        return view('tenant.dashboard', [
            'tenant' => $tenant, 'range' => $range, 'd' => $data,
            'needs'      => $boards->needsAction($tenant->id),     // live (spec D13)
            'unassigned' => $boards->unassigned($tenant->id),      // live
            'notInvoiced' => DashboardAccess::seesMoneyCards($user) ? app(MoneyBoard::class)->notInvoiced($tenant->id) : null,   // live
            'seesQueue'  => PermissionLevel::canView($user, 'sr.qc'),
            'seesExpenses' => PermissionLevel::canView($user, 'expense.approve'),
            'figures'    => $data['figures'],
            'trend'      => $data['trend'],
            'isCompanyAdmin' => DashboardAccess::isCompanyAdmin($user),
        ]);
    }

    /** Phase 1: the money strip only. The full Finance dashboard is built in phase 2. */
    private function finance(Tenant $tenant, DashboardRange $range, callable $cache)
    {
        $money = $cache(fn () => app(BaseCurrencyFigures::class)->forPeriod($tenant, $range->from, $range->to));

        return view('dashboard.finance', ['tenant' => $tenant, 'range' => $range, 'money' => $money]);
    }

    private function frontDesk(Tenant $tenant, $user, DashboardRange $range, callable $cache)
    {
        $d = $cache(fn () => app(FrontDeskBoard::class)->build($tenant, $user, $range));

        return view('dashboard.front-desk', ['tenant' => $tenant, 'range' => $range, 'd' => $d]);
    }

    /** Kept for old callers. */
    public static function fmtMinutes(?int $m): string
    {
        return DashboardFormat::minutes($m);
    }
}
