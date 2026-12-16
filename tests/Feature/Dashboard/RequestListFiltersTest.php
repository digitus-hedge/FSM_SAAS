<?php

namespace Tests\Feature\Dashboard;

use App\Services\Dashboard\CompanyBoard;
use PHPUnit\Framework\Attributes\Test;

/** Role-Dashboards spec 5: the request list filters behind the dashboard links (RDB-033 to RDB-040). A tile and its list must agree. */
class RequestListFiltersTest extends DashboardTestCase
{
    private function ids(array $query, string $who = 'company_admin'): array
    {
        $res = $this->as($who)->get(route('service-requests.index', $query + ['per_page' => 50]))->assertOk();

        return $res->viewData('requests')->pluck('id')->sort()->values()->all();
    }

    #[Test]
    public function rdb_033_unassigned_lists_approved_requests_with_no_technician(): void
    {
        $a = $this->sr('approved');
        $this->sr('approved', ['assigned_tech_user_id' => $this->u['field_technician']->id]);
        $this->sr('pending');

        $this->assertSame([$a->id], $this->ids(['unassigned' => 1]));
        $this->assertSame(app(CompanyBoard::class)->unassigned($this->t->id), count($this->ids(['unassigned' => 1])));
    }

    #[Test]
    public function rdb_034_the_sla_filters_use_the_same_definition_as_the_tiles(): void
    {
        $clock = ['sla_clock_started_at' => '2026-11-18 08:00:00'];
        $risk  = $this->sr('in_progress', $clock + ['sla_resolution_warned_at' => '2026-11-19 05:00:00']);
        $today = $this->sr('in_progress', $clock + ['sla_resolution_breached' => true, 'sla_resolution_due_at' => $this->at('2026-11-19 08:00')]);
        $old   = $this->sr('in_progress', $clock + ['sla_resolution_breached' => true, 'sla_resolution_due_at' => $this->at('2026-11-18 08:00')]);
        $this->sr('in_progress', $clock);

        $b = $this->board();
        $this->assertSame([$risk->id], $this->ids(['sla' => 'risk']));
        $this->assertSame($b['at_risk'], count($this->ids(['sla' => 'risk'])));
        $this->assertSame([$today->id], $this->ids(['sla' => 'breached_today']));
        $this->assertSame($b['breached_today'], count($this->ids(['sla' => 'breached_today'])));
        $this->assertSame([$today->id, $old->id], $this->ids(['sla' => 'breached']));
    }

    #[Test]
    public function rdb_035_rework_lists_requests_sent_back_in_the_dates_given(): void
    {
        $in  = $this->sr('rework');
        $out = $this->sr('completed', ['completed_at' => '2026-11-18 08:00:00']);
        $none = $this->sr('completed', ['completed_at' => '2026-11-18 08:00:00']);
        \DB::table('sr_status_history')->insert([
            ['tenant_id' => $this->t->id, 'service_request_id' => $in->id, 'to_status' => 'rework', 'created_at' => '2026-11-18 10:00:00', 'updated_at' => '2026-11-18 10:00:00'],
            ['tenant_id' => $this->t->id, 'service_request_id' => $out->id, 'to_status' => 'rework', 'created_at' => '2026-08-01 10:00:00', 'updated_at' => '2026-08-01 10:00:00'],
        ]);

        $this->assertSame([$in->id], $this->ids(['rework' => 1, 'rework_from' => '2026-10-21', 'rework_to' => '2026-11-19']));
        $this->assertSame([$in->id, $out->id], $this->ids(['rework' => 1]), 'without dates, any rework counts');
        $this->assertNotContains($none->id, $this->ids(['rework' => 1]));
    }

    #[Test]
    public function rdb_036_feedback_mine_and_today(): void
    {
        $rated = $this->sr('completed', ['client_star_rating' => 5, 'completed_at' => '2026-11-18 08:00:00']);
        $mineToday = $this->sr('pending', ['created_by_user_id' => $this->u['front_desk']->id, 'created_at' => now()]);
        $mineOld   = $this->sr('pending', ['created_by_user_id' => $this->u['front_desk']->id]);
        $this->sr('pending', ['created_at' => now()]);

        $this->assertSame([$rated->id], $this->ids(['feedback' => 1]));
        $this->assertSame([$mineToday->id, $mineOld->id], $this->ids(['mine' => 1], 'front_desk'));
        $this->assertSame([$mineToday->id], $this->ids(['mine' => 1, 'today' => 1], 'front_desk'));
    }

    #[Test]
    public function rdb_037_created_and_completed_dates_are_company_days(): void
    {
        $a = $this->sr('completed', ['created_at' => $this->at('2026-11-18 23:30'), 'completed_at' => $this->at('2026-11-18 23:45')]);
        $b = $this->sr('completed', ['created_at' => $this->at('2026-11-19 00:30'), 'completed_at' => $this->at('2026-11-19 00:45')]);

        $this->assertSame([$a->id], $this->ids(['created_from' => '2026-11-18', 'created_to' => '2026-11-18']));
        $this->assertSame([$b->id], $this->ids(['completed_from' => '2026-11-19', 'completed_to' => '2026-11-19']));
        $this->assertSame([$a->id, $b->id], $this->ids(['created_from' => '2026-11-18', 'created_to' => '2026-11-19']));
    }

    #[Test]
    public function rdb_038_a_bad_date_is_ignored_not_an_error(): void
    {
        $a = $this->sr('pending');
        $this->assertSame([$a->id], $this->ids(['created_from' => 'junk', 'completed_to' => '2026-13-45']));
    }

    #[Test]
    public function rdb_039_the_dashboard_links_land_on_the_same_counts(): void
    {
        $this->sr('approved');
        $this->sr('approved');
        $res = $this->dashboard();
        $res->assertSee(route('service-requests.index', ['unassigned' => 1]), false);
        $this->assertSame(2, $res->viewData('unassigned'));
        $this->assertCount(2, $this->ids(['unassigned' => 1]));
    }
}
