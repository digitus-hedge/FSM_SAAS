<?php

namespace Tests\Feature\Dashboard;

use App\Services\Dashboard\DashboardRange;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/** Role-Dashboards spec 10.1: the range (RDB-001 to RDB-005, RDB-004 for the 366 day cap). No database needed. */
class DashboardRangeTest extends TestCase
{
    private const TZ = 'Asia/Dubai';

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-19 10:00:00', 'UTC'));   // 14:00 on 19 Nov in Dubai
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function make(string $key, ?string $s = null, ?string $e = null): DashboardRange
    {
        return DashboardRange::make($key, $s, $e, self::TZ);
    }

    #[Test]
    public function rdb_001_last_30_days_is_30_calendar_days_and_says_so(): void
    {
        $r = $this->make('last30');
        $this->assertSame(30, $r->days());
        $this->assertSame('2026-10-21', $r->from->toDateString());
        $this->assertSame('2026-11-19', $r->to->toDateString());
        $this->assertCount(30, $r->dates());
    }

    #[Test]
    public function rdb_002_the_other_choices_have_the_right_first_and_last_day(): void
    {
        $this->assertSame([1, '2026-11-19', '2026-11-19'], $this->summary($this->make('today')));
        $this->assertSame([7, '2026-11-13', '2026-11-19'], $this->summary($this->make('last7')));
        $this->assertSame([19, '2026-11-01', '2026-11-19'], $this->summary($this->make('thismonth')));
        $this->assertSame([31, '2026-10-01', '2026-10-31'], $this->summary($this->make('lastmonth')));
        $this->assertSame([30, '2026-10-21', '2026-11-19'], $this->summary($this->make('nonsense')), 'an unknown choice is the default');
    }

    private function summary(DashboardRange $r): array
    {
        return [$r->days(), $r->from->toDateString(), $r->to->toDateString()];
    }

    #[Test]
    public function rdb_003_days_follow_the_company_time_zone_not_utc(): void
    {
        // 21:00 UTC on 19 Nov is already 20 Nov in Dubai
        Carbon::setTestNow(Carbon::parse('2026-11-19 21:00:00', 'UTC'));
        $r = $this->make('today');
        $this->assertSame('2026-11-20', $r->from->toDateString());
        $this->assertSame('2026-11-19 20:00:00', $r->from->copy()->utc()->format('Y-m-d H:i:s'), 'the day starts at 20:00 UTC');
    }

    #[Test]
    public function rdb_004_a_custom_range_is_corrected_not_refused(): void
    {
        $over = $this->make('custom', '2024-01-01', '2026-11-19');
        $this->assertSame(366, $over->days());
        $this->assertSame('2026-11-19', $over->to->toDateString());
        $this->assertSame('Showing 366 days, the most the picker allows.', $over->notice);

        $swapped = $this->make('custom', '2026-11-10', '2026-11-05');
        $this->assertSame(['2026-11-05', '2026-11-10'], [$swapped->from->toDateString(), $swapped->to->toDateString()]);
        $this->assertNull($swapped->notice);

        $future = $this->make('custom', '2026-11-10', '2027-03-01');
        $this->assertSame('2026-11-19', $future->to->toDateString(), 'an end in the future is cut to today');

        $bad = $this->make('custom', 'not a date', '2026-11-10');
        $this->assertSame('last30', $bad->key);
        $this->assertSame(30, $bad->days());
        $this->assertSame('last30', $this->make('custom', '2026-02-31', '2026-03-01')->key, 'a date that does not exist is a bad date');
        $this->assertSame('last30', $this->make('custom')->key);
    }

    #[Test]
    public function rdb_005_the_previous_period_has_the_same_length_straight_before(): void
    {
        [$from, $to] = $this->make('last7')->previous();
        $this->assertSame(['2026-11-06', '2026-11-12'], [$from->toDateString(), $to->toDateString()]);

        [$from, $to] = $this->make('custom', '2026-11-10', '2026-11-12')->previous();
        $this->assertSame(['2026-11-07', '2026-11-09'], [$from->toDateString(), $to->toDateString()]);
    }
}
