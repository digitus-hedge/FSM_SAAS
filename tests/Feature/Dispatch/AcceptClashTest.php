<?php

namespace Tests\Feature\Dispatch;

use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Dispatch\ClashCheck;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** A technician's accepted jobs must not overlap, on the accept screen and the reschedule form (job length 120 minutes). */
class AcceptClashTest extends DispatchTestCase
{
    protected User $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = $this->u['field_technician'];
    }

    /** An accepted job of $tech at $eta (default: me). */
    protected function accepted(string $eta, ?User $tech = null, string $status = 'assigned'): ServiceRequest
    {
        $sr = $this->assigned($tech ?? $this->me, $eta);
        $sr->forceFill(['tech_accepted_at' => now(), 'status' => $status])->save();

        return $sr->fresh();
    }

    /** The time as the form sends it, a number of minutes after a job's start. */
    protected function after(ServiceRequest $sr, int $minutes): string
    {
        return Carbon::parse($sr->scheduled_eta_at)->addMinutes($minutes)->format('Y-m-d\TH:i');
    }

    protected function accept(ServiceRequest $sr, ?string $time)
    {
        return $this->as('field_technician')->post(route('technician.jobs.accept', $sr), $time === null ? [] : ['arrival_time' => $time]);
    }

    public function test_accepting_at_a_time_that_clashes_is_refused_and_names_the_other_job(): void
    {
        $other = $this->accepted('2026-11-20 06:00:00');
        $new   = $this->assigned($this->me, '2026-11-21 06:00:00');

        $res = $this->accept($new, $this->after($other, 60));

        $res->assertSessionHasErrors('arrival_time');
        $this->assertStringContainsString($other->sr_number, session('errors')->first('arrival_time'));
        $this->assertSame($other->sr_number, session('clashes')[0]['number']);
        $this->assertNull($new->fresh()->tech_accepted_at);
        $this->assertSame(Carbon::parse($new->scheduled_eta_at)->toDateTimeString(), Carbon::parse($new->fresh()->scheduled_eta_at)->toDateTimeString());
    }

    public function test_the_refusal_offers_the_next_free_time(): void
    {
        $other = $this->accepted('2026-11-20 06:00:00');
        $new   = $this->assigned($this->me, '2026-11-21 06:00:00');

        $this->accept($new, $this->after($other, 30));

        $this->assertSame($this->after($other, 120), session('free_at'));
    }

    public function test_accepting_at_a_free_time_works_and_records_a_changed_time(): void
    {
        $other = $this->accepted('2026-11-20 06:00:00');
        $new   = $this->assigned($this->me, '2026-11-21 06:00:00');

        $this->accept($new, $this->after($other, 120))->assertSessionHasNoErrors();

        $fresh = $new->fresh();
        $this->assertNotNull($fresh->tech_accepted_at);
        $this->assertSame($this->after($other, 120), Carbon::parse($fresh->scheduled_eta_at)->format('Y-m-d\TH:i'));
        $this->assertSame(1, DB::table('sr_reschedules')->where('service_request_id', $new->id)->count());
    }

    public function test_accepting_without_a_time_keeps_the_assigned_time_and_is_still_checked(): void
    {
        $other = $this->accepted('2026-11-20 06:00:00');
        $clash = $this->assigned($this->me, '2026-11-20 07:00:00');
        $this->accept($clash, null)->assertSessionHasErrors('arrival_time');

        $free = $this->assigned($this->me, '2026-11-22 06:00:00');
        $this->accept($free, null)->assertSessionHasNoErrors();
        $this->assertNotNull($free->fresh()->tech_accepted_at);
        $this->assertSame(0, DB::table('sr_reschedules')->where('service_request_id', $free->id)->count());
    }

    public function test_only_my_accepted_open_jobs_count_as_a_clash(): void
    {
        $at = '2026-11-20 06:00:00';
        $this->accepted($at, $this->tech('Someone else'));                        // another technician
        $notYet = $this->assigned($this->me, $at);                                 // mine, not accepted
        $done = $this->accepted($at, null, 'completed');                           // mine, finished
        $new  = $this->assigned($this->me, '2026-11-21 06:00:00');

        $this->accept($new, $this->after($done, 0))->assertSessionHasNoErrors();
        $this->assertNotNull($new->fresh()->tech_accepted_at);
    }

    public function test_a_job_one_full_job_length_away_is_not_a_clash(): void
    {
        $other = $this->accepted('2026-11-20 06:00:00');
        $new   = $this->assigned($this->me, '2026-11-21 06:00:00');
        $c     = app(ClashCheck::class);

        $this->assertCount(1, $c->clashes($this->t->id, $this->me->id, Carbon::parse($other->scheduled_eta_at)->addMinutes(119), $new->id));
        $this->assertCount(0, $c->clashes($this->t->id, $this->me->id, Carbon::parse($other->scheduled_eta_at)->addMinutes(120), $new->id));
    }

    public function test_the_reschedule_form_refuses_a_clash_and_allows_a_free_time(): void
    {
        $other = $this->accepted('2026-11-20 06:00:00');
        $mine  = $this->accepted('2026-11-21 06:00:00');

        $this->as('field_technician')->post(route('technician.jobs.change-time', $mine), ['new_eta_at' => $this->after($other, 90)])
            ->assertSessionHasErrors('new_eta_at');
        $this->assertSame(0, DB::table('sr_reschedules')->where('service_request_id', $mine->id)->count());

        $this->as('field_technician')->post(route('technician.jobs.change-time', $mine), ['new_eta_at' => $this->after($other, 180)])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('sr_reschedules')->where('service_request_id', $mine->id)->count());
    }

    public function test_moving_the_other_job_first_lets_the_accept_go_through(): void
    {
        $other = $this->accepted('2026-11-20 06:00:00');
        $new   = $this->assigned($this->me, '2026-11-21 06:00:00');
        $time  = $this->after($other, 30);

        $this->accept($new, $time)->assertSessionHasErrors('arrival_time');

        $this->as('field_technician')->post(route('technician.jobs.change-time', $other), ['new_eta_at' => $this->after($other, 300)])->assertSessionHasNoErrors();
        $this->accept($new, $time)->assertSessionHasNoErrors();
        $this->assertNotNull($new->fresh()->tech_accepted_at);
    }

    public function test_the_day_endpoint_lists_the_days_accepted_jobs_with_the_clash_flagged(): void
    {
        $a   = $this->accepted('2026-11-20 06:00:00');
        $b   = $this->accepted('2026-11-20 12:00:00');
        $new = $this->assigned($this->me, '2026-11-21 06:00:00');

        $json = $this->as('field_technician')
            ->getJson(route('technician.jobs.day', $new) . '?at=' . urlencode($this->after($a, 30)))
            ->assertOk()->json();

        $this->assertCount(2, $json['jobs']);
        $this->assertTrue($json['clash']);
        $this->assertSame($this->after($a, 120), $json['free_at']);
        $this->assertSame([true, false], array_column($json['jobs'], 'clash'));
    }

    public function test_the_job_page_shows_the_time_field_and_after_a_refusal_the_clashing_job_with_its_link(): void
    {
        $other = $this->accepted('2026-11-20 06:00:00');
        $new   = $this->assigned($this->me, '2026-11-21 06:00:00');

        $this->as('field_technician')->get(route('technician.jobs.show', $new))->assertOk()
            ->assertSee('name="arrival_time"', false)->assertSee('id="reschedule-time"', false);

        $this->accept($new, $this->after($other, 30));
        $this->as('field_technician')->get(route('technician.jobs.show', $new))->assertOk()
            ->assertSee($other->sr_number)->assertSee('Change its time')->assertSee('Use the next free time');
    }

    public function test_another_technician_cannot_use_the_day_endpoint_of_my_job(): void
    {
        $new = $this->assigned($this->me, '2026-11-21 06:00:00');
        $this->as('team_lead')->getJson(route('technician.jobs.day', $new) . '?at=2026-11-21T06:00')->assertForbidden();
    }
}
