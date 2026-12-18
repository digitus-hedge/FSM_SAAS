<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\Platform\DashboardFigures;
use Illuminate\Http\Request;

/** The platform console home (figures) and the platform audit log. */
class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $f = new DashboardFigures(DashboardFigures::range($request->query('range')));

        return view('platform.dashboard', [
            'f'        => $f,
            'tenants'  => $f->tenants(),
            'users'    => $f->activeUsers(),
            'plans'    => $f->byPlan(),
            'requests' => $f->requestsPerDay(),
            'limits'   => $f->limits(),
            'health'   => $f->health(),
            'events'   => DashboardFigures::eventRows(DashboardFigures::eventsQuery()->limit(5)->get()),
        ]);
    }

    public function audit()
    {
        $page = DashboardFigures::eventsQuery()->paginate(25);
        $rows = DashboardFigures::eventRows($page->items());

        return view('platform.audit', ['page' => $page, 'rows' => $rows]);
    }
}
