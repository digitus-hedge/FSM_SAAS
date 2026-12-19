<?php

namespace Tests\Feature\Technician;

use App\Models\UserNotification;
use Tests\Feature\Dispatch\DispatchTestCase;

/** The technician's wide-screen pages in the office shell (the phone pages are unchanged). */
class TechnicianDeskTest extends DispatchTestCase
{
    public function test_the_desk_home_shows_only_the_technicians_own_jobs(): void
    {
        $mine  = $this->assigned($this->u['field_technician'], now()->setTime(9, 0));
        $other = $this->assigned($this->u['team_lead'], now()->setTime(10, 0));

        $res = $this->as('field_technician')->get(route('technician.desk'));

        $res->assertOk()->assertSee('Good', false)->assertSee($mine->sr_number);
        $ids = $res->viewData('todayJobs')->pluck('id')->all();
        $this->assertContains($mine->id, $ids);
        $this->assertNotContains($other->id, $ids);
        $res->assertSee('My jobs');            // the menu of the office shell
        $res->assertDontSee('Operations queue');
    }

    public function test_my_jobs_lists_by_tab_and_searches(): void
    {
        $a = $this->assigned($this->u['field_technician'], now()->addDay());
        $this->as('field_technician')->get(route('technician.desk.jobs'))->assertOk()->assertSee($a->sr_number);
        $this->as('field_technician')->get(route('technician.desk.jobs', ['tab' => 'done']))->assertOk()->assertDontSee($a->sr_number);
        $this->as('field_technician')->get(route('technician.desk.jobs', ['q' => 'NO-SUCH-JOB']))->assertOk()->assertDontSee($a->sr_number);
    }

    public function test_the_profile_page_opens(): void
    {
        $this->as('field_technician')->get(route('technician.desk.profile'))->assertOk()->assertSee($this->u['field_technician']->email);
    }

    public function test_the_notification_list_opens_in_the_office_shell_for_a_technician(): void
    {
        $this->as('field_technician')->get(route('notifications.index'))->assertOk();
    }

    public function test_a_notification_about_a_request_opens_the_field_job(): void
    {
        $job = $this->assigned($this->u['field_technician'], now()->addDay());
        $n = UserNotification::create([
            'tenant_id' => $job->tenant_id, 'user_id' => $this->u['field_technician']->id, 'event_key' => 'sr.assigned',
            'title' => 'x', 'body' => 'y', 'url' => '/service-requests/' . $job->id,
        ]);

        $this->as('field_technician')->get(route('notifications.open', $n))->assertRedirect(route('technician.jobs.show', $job));
    }

    public function test_the_phone_pages_still_work_and_a_wide_screen_script_is_present(): void
    {
        $this->as('field_technician')->get(route('technician.jobs.index'))->assertOk()->assertSee('min-width: 1000px', false);
        $this->as('field_technician')->get(route('technician.jobs.all'))->assertOk();
    }
}
