<?php

namespace App\Services\Dashboard;

/** Small display helpers shared by the dashboard views (Role-Dashboards spec 3.4). */
class DashboardFormat
{
    /** 135 -> "2 h 15 min". Null or 0 minutes has no value, so it prints a dash. */
    public static function minutes(?int $m): string
    {
        if (! $m) return '—';
        $h  = intdiv($m, 60);
        $mm = $m % 60;

        return $h > 0 ? "{$h} h {$mm} min" : "{$mm} min";
    }

    /** "{n} requests need action." with the company's own word for a request (spec 3.4). */
    public static function needsActionLine(int $n): string
    {
        if ($n <= 0) {
            return 'Nothing is waiting for action.';
        }
        $word = mb_strtolower(term('service_request', $n === 1 ? 'singular' : 'plural'));

        return $n === 1 ? "1 {$word} needs action." : number_format($n) . " {$word} need action.";
    }
}
