<?php

namespace App\Services\Dashboard;

use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * The one place that turns a picker choice into dates (Role-Dashboards spec 3.1).
 * Days are calendar days in the company's time zone, today included: Last 30 days is today and the 29 days before it.
 * `from` is the start of the first day and `to` the end of the last day, both in the company zone. Eloquent and the query
 * connection convert a Carbon to the application zone, so these can be bound as they are.
 */
final class DashboardRange
{
    public const KEYS     = ['today', 'last7', 'last30', 'thismonth', 'lastmonth', 'custom'];
    public const MAX_DAYS = 366;

    private function __construct(
        public readonly string $key,
        public readonly Carbon $from,
        public readonly Carbon $to,
        public readonly string $tz,
        public readonly ?string $notice = null,
    ) {}

    public static function fromRequest(Request $request, Tenant $tenant): self
    {
        return self::make(
            (string) $request->input('range', 'last30'),
            $request->input('start'),
            $request->input('end'),
            $tenant->timezone ?: config('app.timezone'),
        );
    }

    public static function make(string $key, ?string $start, ?string $end, string $tz): self
    {
        $today = Carbon::now($tz)->startOfDay();

        if (! in_array($key, self::KEYS, true)) {
            $key = 'last30';
        }

        if ($key === 'custom') {
            $s = self::parseDate($start, $tz);
            $e = self::parseDate($end, $tz);
            if (! $s || ! $e) {
                $key = 'last30';                      // a bad or missing date falls back to the default
            } else {
                if ($s->gt($today)) $s = $today->copy();
                if ($e->gt($today)) $e = $today->copy();
                if ($s->gt($e)) [$s, $e] = [$e, $s];
                $notice = null;
                if ((int) $s->copy()->utc()->diffInDays($e->copy()->utc(), true) + 1 > self::MAX_DAYS) {
                    $s = $e->copy()->subDays(self::MAX_DAYS - 1);
                    $notice = 'Showing ' . self::MAX_DAYS . ' days, the most the picker allows.';
                }

                return new self('custom', $s->startOfDay(), $e->copy()->endOfDay(), $tz, $notice);
            }
        }

        [$from, $to] = match ($key) {
            'today'     => [$today->copy(), $today->copy()],
            'last7'     => [$today->copy()->subDays(6), $today->copy()],
            'thismonth' => [$today->copy()->startOfMonth(), $today->copy()],
            'lastmonth' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()->startOfDay()],
            default     => [$today->copy()->subDays(29), $today->copy()],
        };

        return new self($key, $from->startOfDay(), $to->copy()->endOfDay(), $tz);
    }

    private static function parseDate(mixed $value, string $tz): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $c = Carbon::createFromFormat('!Y-m-d', $value, $tz);

        return ($c && $c->format('Y-m-d') === $value && $c->year >= 2000) ? $c : null;
    }

    /** The real number of calendar days in the range. */
    public function days(): int
    {
        return (int) Carbon::parse($this->from->toDateString(), 'UTC')->diffInDays(Carbon::parse($this->to->toDateString(), 'UTC'), true) + 1;
    }

    /** The same number of days straight before the range (for the up and down badges). @return array{0: Carbon, 1: Carbon} */
    public function previous(): array
    {
        $days = $this->days();

        return [$this->from->copy()->subDays($days)->startOfDay(), $this->from->copy()->subDay()->endOfDay()];
    }

    /** @return string[] every date of the range, Y-m-d */
    public function dates(): array
    {
        $out = [];
        for ($d = $this->from->copy()->startOfDay(); $d->lte($this->to); $d->addDay()) {
            $out[] = $d->format('Y-m-d');
        }

        return $out;
    }

    /** Start of a company-local date (Y-m-d) as a Carbon, or null for a bad date. Used by the request list filters. */
    public static function dayStart(?string $date, string $tz): ?Carbon
    {
        return self::parseDate($date, $tz)?->startOfDay();
    }

    public function isDefault(): bool
    {
        return $this->key === 'last30';
    }

    public function cacheKey(): string
    {
        return $this->key . ':' . $this->from->toDateString() . ':' . $this->to->toDateString();
    }
}
