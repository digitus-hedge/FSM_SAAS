<?php

namespace Tests\Feature\Dashboard;

use App\Models\DispatchSetting;
use App\Services\Dashboard\CompanyBoard;
use App\Services\Dashboard\DashboardFormat;
use PHPUnit\Framework\Attributes\Test;

/** Role-Dashboards spec 10.2 to 10.4: the fixes, the gate and the Company Admin / Operations Manager dashboard (RDB-003, 006 to 032). */
class CompanyDashboardTest extends DashboardTestCase
{
    // ───────────── 10.1 and 10.2: the fixes ─────────────

    #[Test]
    public function rdb_003_a_request_near_midnight_falls_on_the_company_day_whatever_utc_says(): void
    {
        $this->sr('pending', ['created_at' => $this->at('2026-11-18 23:30')]);     // 18 Nov in Dubai (19:30 UTC)
        $this->sr('pending', ['created_at' => $this->at('2026-11-19 00:30')]);     // 19 Nov in Dubai (20:30 UTC on the 18th)

        $this->assertSame(1, $this->board('company_admin', $this->range('custom', '2026-11-18', '2026-11-18'))['created']);
        $this->assertSame(1, $this->board('company_admin', $this->range('custom', '2026-11-19', '2026-11-19'))['created']);
    }

    #[Test]
    public function rdb_006_pending_counts_as_open_in_the_list_the_total_and_the_needs_action_line(): void
    {
        $this->sr('pending');
        $this->sr('approved', ['assigned_tech_user_id' => $this->u['field_technician']->id]);
        $this->sr('completed', ['completed_at' => '2026-11-18 08:00:00']);

        $b = $this->board();
        $this->assertSame(2, $b['open_total']);
        $this->assertEqualsCanonicalizing(['pending', 'approved'], array_column($b['by_status'], 'status'));

        $this->dashboard()->assertOk()->assertSee('1 service request needs action.');
    }

    #[Test]
    public function rdb_007_nothing_completed_says_no_data_yet_never_zero_percent(): void
    {
        $this->sr('pending');
        $b = $this->board();

        $this->assertNull($b['sla_resolution']);
        $this->assertNull($b['sla_response']);
        $this->assertNull($b['first_time_fix']);
        $this->assertNull($b['times']['response']);
        $this->assertNull($b['deltas']['sla']);

        $this->dashboard()->assertOk()->assertSeeInOrder(['SLA met, resolution', 'No data yet'])->assertSeeInOrder(['First-time fix', 'No data yet']);
    }

    #[Test]
    public function rdb_008_first_time_fix_counts_only_requests_completed_in_the_range(): void
    {
        $this->sr('completed', ['completed_at' => '2026-11-18 08:00:00']);
        $this->sr('completed', ['completed_at' => '2026-11-18 09:00:00', 'rework_count' => 1]);
        $this->sr('in_progress', ['rework_count' => 2]);                                    // created in range but not completed: no effect

        $f = $this->board()['first_time_fix'];
        $this->assertSame(['first_time' => 1, 'completed' => 2, 'percent' => 50.0], $f);
    }

    #[Test]
    public function rdb_009_the_needs_action_words_follow_the_spec_and_ignore_the_range(): void
    {
        \App\Models\Tenant::setCurrent($this->t);                                          // term() reads the company's own words
        $this->assertSame('Nothing is waiting for action.', DashboardFormat::needsActionLine(0));
        $this->assertSame('1 service request needs action.', DashboardFormat::needsActionLine(1));
        $this->assertSame('2 service requests need action.', DashboardFormat::needsActionLine(2));

        $this->sr('pending', ['created_at' => '2026-08-01 08:00:00']);                      // three months old
        $this->assertSame(1, app(CompanyBoard::class)->needsAction($this->t->id)['total']);
        $this->dashboard('company_admin', ['range' => 'today'])->assertOk()->assertSee('1 service request needs action.');
    }

    #[Test]
    public function rdb_010_response_time_is_first_punch_in_minus_the_clock_start_net_of_paused_minutes(): void
    {
        $this->sr('in_progress', [
            'sla_clock_started_at' => '2026-11-18 08:00:00', 'first_punch_in_at' => '2026-11-18 09:30:00', 'sla_paused_minutes' => 30,
            'tech_accepted_at' => '2026-11-18 08:05:00',                                    // the old source: must not be used
        ]);

        $this->assertSame(['median' => 60, 'average' => 60, 'count' => 1], $this->board()['times']['response']);
    }

    #[Test]
    public function rdb_011_sla_counts_open_breached_requests_and_leaves_out_masters_and_paused_ones(): void
    {
        $clock = ['sla_clock_started_at' => '2026-11-10 08:00:00'];
        $this->sr('completed', $clock + ['completed_at' => '2026-11-12 08:00:00', 'sla_resolution_due_at' => '2026-11-13 08:00:00']);          // met
        $this->sr('in_progress', $clock + ['sla_resolution_due_at' => '2026-11-15 08:00:00', 'sla_resolution_breached' => true]);              // open and breached
        $this->sr('completed', $clock + ['completed_at' => '2026-11-12 08:00:00', 'sla_resolution_due_at' => '2026-11-11 08:00:00', 'is_master_sr' => true]); // master: left out
        $this->sr('in_progress', $clock + ['sla_resolution_due_at' => '2026-11-15 08:00:00', 'sla_resolution_breached' => true, 'sla_paused_at' => '2026-11-16 08:00:00']); // paused: left out

        $this->assertSame(['met' => 1, 'missed' => 1, 'total' => 2, 'percent' => 50.0], $this->board()['sla_resolution']);
    }

    #[Test]
    public function rdb_012_feedback_is_the_average_stars_and_nps(): void
    {
        foreach ([[5, 10], [3, 3], [4, 9]] as [$stars, $nps]) {
            $this->sr('completed', ['completed_at' => '2026-11-18 08:00:00', 'client_star_rating' => $stars, 'client_nps_score' => $nps]);
        }
        $this->sr('completed', ['completed_at' => '2026-11-18 08:00:00']);                  // no rating: not counted

        $this->assertSame(['stars' => 4.0, 'stars_count' => 3, 'nps' => 33, 'nps_count' => 3], $this->board()['feedback']);
        $this->dashboard()->assertSee('4.0 stars');
    }

    #[Test]
    public function rdb_012b_no_ratings_says_so(): void
    {
        $this->sr('completed', ['completed_at' => '2026-11-18 08:00:00']);
        $this->assertNull($this->board()['feedback']);
        $this->dashboard()->assertSee('No ratings yet');
    }

    // ───────────── 10.3 gate and narrowing ─────────────

    #[Test]
    public function rdb_013_each_role_reaches_the_dashboard_its_permission_names(): void
    {
        $this->dashboard('company_admin')->assertOk()->assertSee('Company report');
        $this->dashboard('operations_manager')->assertOk()->assertSee('Company report');
        $this->dashboard('finance')->assertOk()->assertSee('Finance');
        $this->dashboard('front_desk')->assertOk()->assertSee('Front desk');
        $this->dashboard('team_lead')->assertRedirect();
        $this->dashboard('field_technician')->assertRedirect();
        $this->actingAs($this->makeUser($this->t, 'client_user'))->get(route('tenant.dashboard'))->assertRedirect(route('portal.dashboard'));
    }

    #[Test]
    public function rdb_013b_a_user_with_no_dashboard_key_gets_403(): void
    {
        $om = $this->u['operations_manager'];
        $this->override($om, 'dashboard.company', 'none');
        $this->override($om, 'dashboard.team', 'none');

        $this->dashboard('operations_manager')->assertForbidden();
    }

    #[Test]
    public function rdb_014_front_desk_sees_only_its_own_requests_but_todays_calls_counts_every_front_desk_user(): void
    {
        $other = $this->makeUser($this->t, 'front_desk', 'second.desk@fab.test');
        $mine  = $this->sr('pending', ['created_by_user_id' => $this->u['front_desk']->id, 'created_at' => now()]);
        $old   = $this->sr('approved', ['created_by_user_id' => $this->u['front_desk']->id, 'created_at' => '2026-11-10 08:00:00']);
        $theirs = $this->sr('pending', ['created_by_user_id' => $other->id, 'created_at' => now()]);
        $admins = $this->sr('pending', ['created_by_user_id' => $this->u['company_admin']->id, 'created_at' => now()]);

        $res = $this->dashboard('front_desk')->assertOk();
        $d = $res->viewData('d');

        $this->assertSame(2, $d['todays_calls'], 'my request and the other front desk user\'s, not the admin\'s');
        $this->assertSame(1, $d['new_today']);
        $this->assertSame(2, $d['open_total']);
        $res->assertSee($mine->sr_number)->assertSee($old->sr_number)->assertDontSee($theirs->sr_number)->assertDontSee($admins->sr_number);
    }

    #[Test]
    public function rdb_015_finance_sees_the_money_page_and_no_operational_lists(): void
    {
        $this->sr('pending');
        $this->dashboard('finance')->assertOk()->assertSee('id="dx-money"', false)->assertDontSee('To approve')->assertDontSee('Technician workload');
    }

    #[Test]
    public function rdb_017_the_money_cards_are_for_the_company_admin_or_a_money_override(): void
    {
        $this->dashboard('company_admin')->assertSee('id="dx-money"', false);
        $this->dashboard('operations_manager')->assertOk()->assertDontSee('id="dx-money"', false);

        $this->override($this->u['operations_manager'], 'invoice.manage', 'full');
        \Illuminate\Support\Facades\Cache::flush();                                         // the board is kept 60 seconds
        $this->dashboard('operations_manager')->assertSee('id="dx-money"', false);
    }

    #[Test]
    public function rdb_018_another_companys_requests_never_appear(): void
    {
        $other = $this->makeTenant(slug: 'oth');
        $this->sr('pending', [], $other);
        $this->sr('pending');

        $this->assertSame(1, $this->board()['open_total']);
        $this->assertSame(1, app(CompanyBoard::class)->needsAction($this->t->id)['total']);
        $this->assertSame(1, app(CompanyBoard::class)->needsAction($other->id)['total']);
    }

    // ───────────── 10.4 the figures ─────────────

    #[Test]
    public function rdb_019_the_now_counts_queue_unassigned_at_risk_and_breached_today(): void
    {
        $clock = ['sla_clock_started_at' => '2026-11-18 08:00:00'];
        $this->sr('pending');                                                               // to approve
        $this->sr('pending', ['quote_requested_at' => '2026-11-18 09:00:00']);             // waiting for a quote: not for approval
        $this->sr('pending', ['contract_choice_pending' => true]);                         // contract choice
        $this->sr('pending_review');                                                        // to review
        $this->sr('approved');                                                              // unassigned
        $this->sr('approved', ['assigned_tech_user_id' => $this->u['field_technician']->id]);
        $this->sr('in_progress', $clock + ['sla_resolution_warned_at' => '2026-11-19 05:00:00', 'sla_resolution_due_at' => '2026-11-19 20:00:00']);      // at risk
        $this->sr('in_progress', $clock + ['sla_resolution_breached' => true, 'sla_resolution_due_at' => $this->at('2026-11-19 08:00')]);                // breached today
        $this->sr('in_progress', $clock + ['sla_resolution_breached' => true, 'sla_resolution_due_at' => $this->at('2026-11-18 08:00')]);                // breached yesterday

        $board = app(CompanyBoard::class);
        $this->assertSame(['to_approve' => 1, 'contract_choice' => 1, 'to_review' => 1, 'total' => 3], $board->needsAction($this->t->id));
        $this->assertSame(1, $board->unassigned($this->t->id));
        $b = $this->board();
        $this->assertSame(1, $b['at_risk']);
        $this->assertSame(1, $b['breached_today']);
    }

    #[Test]
    public function rdb_020_sla_met_by_priority_comes_from_one_grouped_query(): void
    {
        $clock = ['sla_clock_started_at' => '2026-11-10 08:00:00'];
        $this->sr('completed', $clock + ['priority' => 'high', 'completed_at' => '2026-11-12 08:00:00', 'sla_resolution_due_at' => '2026-11-13 08:00:00']);
        $this->sr('completed', $clock + ['priority' => 'high', 'completed_at' => '2026-11-14 08:00:00', 'sla_resolution_due_at' => '2026-11-13 08:00:00']);
        $this->sr('completed', $clock + ['priority' => 'low', 'completed_at' => '2026-11-12 08:00:00', 'sla_resolution_due_at' => '2026-11-13 08:00:00']);

        $p = $this->board()['sla_by_priority'];
        $this->assertSame(50.0, $p['high']['percent']);
        $this->assertSame(100.0, $p['low']['percent']);
        $this->assertNull($p['emergency'], 'no requests: no data yet');
    }

    #[Test]
    public function rdb_021_workload_today_is_booked_time_against_the_day_with_the_dispatch_colours(): void
    {
        $tech = $this->u['field_technician'];
        $tech->forceFill(['daily_capacity_minutes' => 480])->save();
        DispatchSetting::forTenant($this->t->id)->forceFill(['job_minutes' => 120])->save();
        for ($i = 0; $i < 2; $i++) {
            $this->sr('assigned', ['assigned_tech_user_id' => $tech->id, 'scheduled_eta_at' => $this->at('2026-11-19 1' . $i . ':00')]);
        }
        $row = collect($this->board()['workload'])->firstWhere('id', $tech->id);
        $this->assertSame(['jobs' => 2, 'percent' => 50.0, 'band' => 'green'], ['jobs' => $row['jobs'], 'percent' => $row['percent'], 'band' => $row['band']]);

        for ($i = 0; $i < 2; $i++) {
            $this->sr('assigned', ['assigned_tech_user_id' => $tech->id, 'scheduled_eta_at' => $this->at('2026-11-19 1' . ($i + 2) . ':00')]);
        }
        $row = collect($this->board()['workload'])->firstWhere('id', $tech->id);
        $this->assertSame(100.0, $row['percent']);
        $this->assertSame('red', $row['band']);
    }

    #[Test]
    public function rdb_022_created_and_completed_have_a_badge_against_the_previous_period(): void
    {
        $this->sr('pending', ['created_at' => '2026-11-18 08:00:00']);
        $this->sr('pending', ['created_at' => '2026-11-17 08:00:00']);
        $this->sr('pending', ['created_at' => '2026-10-10 08:00:00']);                      // in the previous 30 days

        $b = $this->board();
        $this->assertSame(2, $b['created']);
        $this->assertSame(['text' => '100%', 'up' => true, 'good' => true], $b['deltas']['created']);
        $this->assertNull($b['deltas']['completed'], 'nothing to compare: no badge');
    }

    #[Test]
    public function rdb_023_rework_counts_distinct_requests_sent_back_in_the_range(): void
    {
        $a = $this->sr('rework');
        $b = $this->sr('completed', ['completed_at' => '2026-11-18 08:00:00']);
        foreach ([$a, $a, $b] as $sr) {
            \DB::table('sr_status_history')->insert(['tenant_id' => $this->t->id, 'service_request_id' => $sr->id, 'from_status' => 'in_progress', 'to_status' => 'rework',
                'created_at' => '2026-11-18 10:00:00', 'updated_at' => '2026-11-18 10:00:00']);
        }
        \DB::table('sr_status_history')->insert(['tenant_id' => $this->t->id, 'service_request_id' => $b->id, 'from_status' => 'in_progress', 'to_status' => 'rework',
            'created_at' => '2026-08-01 10:00:00', 'updated_at' => '2026-08-01 10:00:00']);

        $this->assertSame(2, $this->board()['rework']);
    }

    #[Test]
    public function rdb_024_review_time_is_creation_to_approval(): void
    {
        $sr = $this->sr('approved', ['created_at' => '2026-11-18 08:00:00']);
        \DB::table('sr_status_history')->insert(['tenant_id' => $this->t->id, 'service_request_id' => $sr->id, 'from_status' => 'pending', 'to_status' => 'approved',
            'created_at' => '2026-11-18 09:15:00', 'updated_at' => '2026-11-18 09:15:00']);

        $this->assertSame(75, $this->board()['times']['review']['median']);
    }

    #[Test]
    public function rdb_025_times_show_the_median_with_the_average_beside_it(): void
    {
        foreach ([10, 20, 90] as $m) {
            $this->sr('in_progress', ['sla_clock_started_at' => '2026-11-18 08:00:00', 'first_punch_in_at' => now()->setDate(2026, 11, 18)->setTime(8, 0)->addMinutes($m)]);
        }
        $this->assertSame(['median' => 20, 'average' => 40, 'count' => 3], $this->board()['times']['response']);
    }

    #[Test]
    public function rdb_026_top_clients_and_usage_are_for_the_company_admin_only(): void
    {
        $this->sr('pending');
        $this->sr('pending');
        $admin = $this->board('company_admin');
        $ops   = $this->board('operations_manager');

        $this->assertSame([['id' => $this->client->id, 'name' => 'Acme Client', 'count' => 2]], $admin['top_clients']);
        $this->assertArrayHasKey('usage', $admin);
        $this->assertArrayNotHasKey('top_clients', $ops);
        $this->assertArrayNotHasKey('usage', $ops);
        $this->assertNull($ops['money']);
    }

    #[Test]
    public function rdb_027_the_trend_buckets_use_the_company_time_zone(): void
    {
        $this->sr('pending', ['created_at' => $this->at('2026-11-01 00:30')]);             // 31 Oct in UTC, 1 Nov in Dubai
        $m = $this->board()['trend']['monthly'];
        $i = array_search('Nov 2026', $m['full'], true);

        $this->assertSame(1, $m['created'][$i]);
        $this->assertSame(0, $m['created'][$i - 1]);
    }

    #[Test]
    public function rdb_028_the_money_cards_hold_invoiced_collected_and_overdue_in_the_base_currency(): void
    {
        $c = $this->makeClient($this->t, 'Payer');
        $this->makeInvoice($this->t, $c, ['total' => 500, 'balance' => 500, 'issued_at' => '2026-11-10 08:00:00']);
        $this->makeInvoice($this->t, $c, ['total' => 300, 'balance' => 300, 'issued_at' => '2026-11-11 08:00:00', 'due_date' => '2026-11-01', 'status' => 'overdue']);
        $this->makeInvoice($this->t, $c, ['total' => 999, 'balance' => 999, 'status' => 'draft', 'issued_at' => '2026-11-11 08:00:00']);        // a draft is not invoiced

        $m = $this->board()['money'];
        $this->assertSame('AED', $m['currency']);
        $this->assertSame('800.00', $m['invoiced']);
        $this->assertSame(1, $m['overdue_count']);
        $this->dashboard()->assertSee('AED 800.00')->assertSee('1 invoice past due');
    }

    #[Test]
    public function rdb_029_a_plan_without_reports_full_leaves_the_b8_cards_out(): void
    {
        $this->assertNotNull($this->board()['figures']);
        $starter = $this->makeTenant($this->starterPlan(), slug: 'stx');
        $admin = $this->makeUser($starter, 'company_admin');
        $this->assertNull(app(CompanyBoard::class)->build($starter, $admin, $this->range())['figures']);
    }

    #[Test]
    public function rdb_030_the_page_says_how_many_days_and_which_company_time(): void
    {
        $this->dashboard()->assertSee('30 days')->assertSee('21 Oct 2026')->assertSee('19 Nov 2026');
        $this->dashboard('company_admin', ['range' => 'custom', 'start' => '2020-01-01', 'end' => '2026-11-19'])->assertSee('Showing 366 days, the most the picker allows.');
        $this->dashboard('company_admin', ['range' => 'custom', 'start' => 'junk', 'end' => '2026-11-19'])->assertOk()->assertSee('30 days');
    }
}
