<?php

namespace Tests\Feature\Security;

use App\Models\Client;
use App\Models\ServiceRequest;
use App\Models\SrNote;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Currency\BillingTestCase;

/**
 * Notes on a request: internal, or "Visible in client portal". Office users with sr.view full or record_level write
 * (narrowed like the request list), notes are add-only, and the Company Admin and Operations Manager can stop sharing one.
 * The portal shows shared notes only, with the author's first name and the company name.
 */
class RequestNotesTest extends BillingTestCase
{
    private Tenant $t;
    private Client $client;
    private array $u = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->t = $this->makeTenant(slug: 'nts');
        $this->client = $this->makeClient($this->t);
        foreach (['client_admin' => 'Client Admin', 'client_viewer' => 'Client Viewer'] as $code => $name) {
            \App\Models\Role::firstOrCreate(['tenant_id' => $this->t->id, 'code' => $code], ['name' => $name, 'is_standard' => false]);
        }
        foreach (['company_admin', 'operations_manager', 'finance', 'front_desk', 'client_admin', 'client_viewer'] as $code) {
            $this->u[$code] = $this->makeUser($this->t, $code);
        }
        foreach (['client_admin', 'client_viewer'] as $code) {
            $this->u[$code]->forceFill(['client_id' => $this->client->id, 'site_scope_json' => [1]])->save();
        }
    }

    private function sr(string $status = 'approved', ?int $createdBy = null): ServiceRequest
    {
        $sr = $this->makeServiceRequest($this->t, $this->client, $status);
        $sr->forceFill(['created_by_user_id' => $createdBy])->save();

        return $sr;
    }

    private function note(ServiceRequest $sr, string $visibility, string $body = 'A note', string $who = 'company_admin'): SrNote
    {
        return SrNote::create(['tenant_id' => $this->t->id, 'service_request_id' => $sr->id, 'user_id' => $this->u[$who]->id,
            'visibility' => $visibility, 'source' => 'user', 'body' => $body]);
    }

    private function addNote(string $who, ServiceRequest $sr, array $data)
    {
        return $this->actingAs($this->u[$who])->post(route('service-requests.notes.store', $sr), $data);
    }

    private function audits(string $action): int
    {
        return DB::table('activity_logs')->where('tenant_id', $this->t->id)->where('action', $action)->count();
    }

    public function test_office_users_add_an_internal_and_a_shared_note_at_any_status_and_it_is_audited(): void
    {
        foreach (['pending', 'approved', 'in_progress', 'completed', 'cancelled'] as $status) {
            $sr = $this->sr($status);
            $this->addNote('operations_manager', $sr, ['body' => "Note at {$status}", 'visibility' => 'internal'])->assertSessionHasNoErrors();
            $this->addNote('front_desk', $sr, ['body' => "Shared at {$status}", 'visibility' => 'client_visible'])->assertSessionHasNoErrors();
            $this->assertSame(2, SrNote::where('service_request_id', $sr->id)->count());
        }
        $this->assertSame(10, $this->audits('sr.note_added'));
        $this->assertSame('client_visible', SrNote::where('body', 'Shared at pending')->first()->visibility);
    }

    public function test_a_note_needs_a_body_of_at_most_2000_characters_and_a_known_visibility(): void
    {
        $sr = $this->sr();
        $this->addNote('company_admin', $sr, ['body' => '', 'visibility' => 'internal'])->assertSessionHasErrors('body');
        $this->addNote('company_admin', $sr, ['body' => str_repeat('a', 2001), 'visibility' => 'internal'])->assertSessionHasErrors('body');
        $this->addNote('company_admin', $sr, ['body' => 'ok', 'visibility' => 'public'])->assertSessionHasErrors('visibility');
        $this->assertSame(0, SrNote::count());
    }

    public function test_finance_and_the_client_roles_cannot_add_office_notes(): void
    {
        $sr = $this->sr();
        foreach (['finance', 'client_admin', 'client_viewer'] as $who) {
            $this->assertNotSame(200, $this->addNote($who, $sr, ['body' => 'x', 'visibility' => 'internal'])->getStatusCode());
        }
        $this->assertSame(0, SrNote::count());
    }

    public function test_field_roles_are_sent_to_the_field_app_and_write_no_office_note(): void
    {
        $lead = $this->makeUser($this->t, 'team_lead');
        $sr = $this->sr('approved', $lead->id);

        $this->actingAs($lead)->post(route('service-requests.notes.store', $sr), ['body' => 'x', 'visibility' => 'internal'])->assertRedirect();
        $this->assertSame(0, SrNote::count());
    }

    public function test_another_companys_request_is_a_404(): void
    {
        $t2 = $this->makeTenant(slug: 'oth');
        $c2 = $this->makeClient($t2, 'Other');
        $foreign = $this->makeServiceRequest($t2, $c2, 'approved');

        $this->addNote('company_admin', $foreign, ['body' => 'x', 'visibility' => 'internal'])->assertNotFound();
        $this->assertSame(0, SrNote::count());
    }

    public function test_stop_sharing_turns_a_shared_note_internal_for_the_admin_and_operations_manager_only(): void
    {
        $sr = $this->sr();
        $n1 = $this->note($sr, 'client_visible', 'one');
        $n2 = $this->note($sr, 'client_visible', 'two');

        $this->actingAs($this->u['front_desk'])->post(route('service-requests.notes.unshare', [$sr, $n1->id]))->assertForbidden();
        $this->assertSame('client_visible', $n1->fresh()->visibility);

        $this->actingAs($this->u['operations_manager'])->post(route('service-requests.notes.unshare', [$sr, $n1->id]))->assertSessionHasNoErrors();
        $this->actingAs($this->u['company_admin'])->post(route('service-requests.notes.unshare', [$sr, $n2->id]))->assertSessionHasNoErrors();

        $this->assertSame('internal', $n1->fresh()->visibility);
        $this->assertSame('internal', $n2->fresh()->visibility);
        $this->assertSame('one', $n1->fresh()->body);
        $this->assertSame(2, $this->audits('sr.note_unshared'));
    }

    public function test_there_is_no_route_to_edit_or_delete_a_note(): void
    {
        $sr = $this->sr();
        $n = $this->note($sr, 'internal');
        $url = route('service-requests.notes.unshare', [$sr, $n->id]);

        $this->actingAs($this->u['company_admin'])->put($url, ['body' => 'changed'])->assertStatus(405);
        $this->actingAs($this->u['company_admin'])->delete($url)->assertStatus(405);
        $this->assertSame(1, SrNote::count());
    }

    public function test_the_office_page_lists_notes_with_their_badges_and_the_stop_sharing_button(): void
    {
        $sr = $this->sr();
        $this->note($sr, 'internal', 'Private thing');
        $this->note($sr, 'client_visible', 'Public thing');

        $html = $this->actingAs($this->u['operations_manager'])->get(route('service-requests.show', $sr))->assertOk()->getContent();
        $this->assertStringContainsString('Private thing', $html);
        $this->assertStringContainsString('Visible in client portal', $html);
        $this->assertStringContainsString('Stop sharing with client', $html);

        $html = $this->actingAs($this->u['front_desk'])->get(route('service-requests.show', $sr))->assertOk()->getContent();
        $this->assertStringContainsString('Public thing', $html);
        $this->assertStringNotContainsString('Stop sharing with client', $html);
    }

    public function test_the_portal_shows_shared_notes_only_with_first_name_and_company(): void
    {
        $sr = $this->sr();
        $this->note($sr, 'internal', 'SECRET internal words');
        $this->note($sr, 'client_visible', 'Hello from the team');

        $html = $this->actingAs($this->u['client_admin'])->get(route('portal.requests.show', $sr))->assertOk()->getContent();

        $this->assertStringContainsString('Hello from the team', $html);
        $this->assertStringNotContainsString('SECRET internal words', $html);
        $this->assertStringContainsString('Company_admin, NTS Ltd', $html);
        $this->assertStringNotContainsString('Company_admin nts', $html);          // the full name never shows
    }

    public function test_after_stop_sharing_the_note_leaves_the_portal(): void
    {
        $sr = $this->sr();
        $n = $this->note($sr, 'client_visible', 'Temporary words');
        $this->actingAs($this->u['client_viewer'])->get(route('portal.requests.show', $sr))->assertSee('Temporary words');

        $this->actingAs($this->u['company_admin'])->post(route('service-requests.notes.unshare', [$sr, $n->id]));

        $this->actingAs($this->u['client_viewer'])->get(route('portal.requests.show', $sr))->assertOk()->assertDontSee('Temporary words');
    }

    public function test_a_script_in_a_note_is_shown_as_plain_text_in_the_office_and_the_portal(): void
    {
        $sr = $this->sr();
        $evil = "<script>alert('x')</script>\nsecond line";
        $this->note($sr, 'client_visible', $evil);

        $office = $this->actingAs($this->u['company_admin'])->get(route('service-requests.show', $sr))->assertOk()->getContent();
        $portal = $this->actingAs($this->u['client_admin'])->get(route('portal.requests.show', $sr))->assertOk()->getContent();

        foreach (['office' => $office, 'portal' => $portal] as $where => $html) {
            $this->assertStringNotContainsString("<script>alert('x')</script>", $html, $where);
            $this->assertStringContainsString('&lt;script&gt;alert(&#039;x&#039;)&lt;/script&gt;', $html, $where);
        }
    }
}
