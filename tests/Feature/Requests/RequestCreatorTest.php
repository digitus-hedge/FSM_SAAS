<?php

namespace Tests\Feature\Requests;

use App\Models\Role;
use App\Models\ServiceRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Forms\FormsTestCase;

/**
 * Asset-QR-Reporting spec section 8: the portal's "Raise a request" form, the technician's scan and the team lead's form all create
 * their request through the one RequestCreator, so each gets the checklist, contract coverage and the approval modes.
 */
class RequestCreatorTest extends FormsTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $plan = $this->t->plan;
        $plan->features = array_merge((array) $plan->features, ['assets_basic' => true, 'assets_full' => true]);
        $plan->save();
        foreach ($this->u as $k => $user) {
            $this->u[$k] = $user->fresh();
        }
    }

    private function portalAdmin()
    {
        Role::firstOrCreate(['tenant_id' => $this->t->id, 'code' => 'client_admin'], ['name' => 'Client Admin', 'is_standard' => false]);
        $u = $this->makeUser($this->t, 'client_admin', 'admin@client.test');
        $u->forceFill(['client_id' => $this->client->id])->save();

        return $u->fresh();
    }

    private function latest(): ServiceRequest
    {
        return ServiceRequest::withoutGlobalScopes()->where('tenant_id', $this->t->id)->orderByDesc('id')->firstOrFail();
    }

    private function checklistCategory(array $over = [])
    {
        $tpl = $this->makeTemplate();

        return $this->makeCategory(array_merge(['active_form_template_id' => $tpl->id], $over));
    }

    /* ---------- the portal's normal form ---------- */

    public function test_the_portal_form_keeps_its_fields_and_now_binds_checklist_and_team_lead(): void
    {
        $cat = $this->checklistCategory();
        DB::table('service_category_team_leads')->insert(['tenant_id' => $this->t->id, 'service_category_id' => $cat->id, 'team_lead_user_id' => $this->u['team_lead']->id, 'created_at' => now(), 'updated_at' => now()]);
        $admin = $this->portalAdmin();

        $res = $this->actingAs($admin)->post(route('portal.requests.raise.store'), [
            'project_site_id' => $this->site->id, 'service_category_id' => $cat->id, 'description' => 'No cooling',
            'photos' => [UploadedFile::fake()->image('p.jpg')],
        ]);

        $sr = $this->latest();
        $res->assertRedirect(route('portal.requests.show', $sr))->assertSessionHas('success', 'Request raised — ' . $sr->sr_number);
        $this->assertSame('client_portal', $sr->source);
        $this->assertSame('medium', $sr->priority);
        $this->assertSame('pending', $sr->status);
        $this->assertSame($cat->name . ' — ' . $this->site->name, $sr->title);
        $this->assertSame('No cooling', $sr->description);
        $this->assertSame($admin->id, $sr->created_by_user_id);
        $this->assertSame($this->u['team_lead']->id, $sr->team_lead_user_id);
        $this->assertNotNull($sr->form_template_version_id, 'the checklist is bound');
        $this->assertSame(1, DB::table('sr_status_history')->where('service_request_id', $sr->id)->count());
        $this->assertSame(1, DB::table('attachments')->where('attachable_id', $sr->id)->count());
    }

    public function test_the_portal_form_is_still_client_admin_only_and_refuses_another_clients_site(): void
    {
        $cat = $this->makeCategory();
        $other = $this->makeClient($this->t, 'Other');
        $theirSite = \App\Models\ProjectSite::withoutGlobalScopes()->create(['tenant_id' => $this->t->id, 'client_id' => $other->id, 'name' => 'Their site']);

        $this->actingAs($this->portalAdmin())->post(route('portal.requests.raise.store'), ['project_site_id' => $theirSite->id, 'service_category_id' => $cat->id, 'description' => 'abc'])->assertNotFound();

        $user = $this->makeUser($this->t, 'client_user', 'cu@client.test');
        $user->forceFill(['client_id' => $this->client->id])->save();
        $this->actingAs($user->fresh())->post(route('portal.requests.raise.store'), ['project_site_id' => $this->site->id, 'service_category_id' => $cat->id, 'description' => 'abc'])->assertForbidden();
        $this->assertSame(0, ServiceRequest::withoutGlobalScopes()->where('tenant_id', $this->t->id)->count());
    }

    public function test_the_portal_form_gets_the_approval_modes_and_the_client_gets_the_approved_email(): void
    {
        $cat = $this->makeCategory(['approval_mode' => 'always_auto']);
        \App\Models\ClientContact::withoutGlobalScopes()->create(['tenant_id' => $this->t->id, 'client_id' => $this->client->id, 'name' => 'Pat', 'email' => 'pat@client.test', 'is_primary' => true, 'is_active' => true]);

        $this->actingAs($this->portalAdmin())->post(route('portal.requests.raise.store'), ['project_site_id' => $this->site->id, 'service_category_id' => $cat->id, 'description' => 'abc'])->assertRedirect();

        $this->assertSame('approved', $this->latest()->status);
        $this->assertSame(1, DB::table('message_logs')->where('tenant_id', $this->t->id)->where('event_key', 'sr.approved')->count());
    }

    /* ---------- the team lead's form ---------- */

    public function test_the_team_lead_form_binds_the_checklist_keeps_the_request_on_their_queue_and_tags_a_qr_request(): void
    {
        $cat = $this->checklistCategory();
        $asset = $this->makeAsset($cat);

        $this->actingAs($this->u['team_lead'])->post(route('technician.team.desktop.requests.store'), [
            'client_id' => $this->client->id, 'project_site_id' => $this->site->id, 'service_category_id' => $cat->id, 'primary_asset_id' => $asset->id,
            'priority' => 'high', 'title' => 'Motor hot', 'description' => 'Smells', 'from_qr' => 1,
            'attachments' => [UploadedFile::fake()->image('p.jpg')],
        ])->assertRedirect();

        $sr = $this->latest();
        $this->assertSame('qr_scan', $sr->source);
        $this->assertSame('high', $sr->priority);
        $this->assertSame($asset->id, $sr->primary_asset_id);
        $this->assertSame($this->u['team_lead']->id, $sr->team_lead_user_id);
        $this->assertNotNull($sr->form_template_version_id);
        $this->assertSame(1, DB::table('attachments')->where('attachable_id', $sr->id)->count());
    }

    public function test_the_team_lead_form_without_the_qr_flag_is_front_desk(): void
    {
        $cat = $this->makeCategory();
        $this->actingAs($this->u['team_lead'])->post(route('technician.team.desktop.requests.store'), [
            'client_id' => $this->client->id, 'project_site_id' => $this->site->id, 'service_category_id' => $cat->id, 'priority' => 'low', 'title' => 'Plain',
        ])->assertRedirect();

        $this->assertSame('front_desk', $this->latest()->source);
    }

    /* ---------- the technician's scan ---------- */

    private function punchedIn()
    {
        $tech = $this->u['field_technician'];
        $tech->forceFill(['team_lead_id' => $this->u['team_lead']->id])->save();
        $job = ServiceRequest::withoutGlobalScopes()->create([
            'tenant_id' => $this->t->id, 'sr_number' => ServiceRequest::nextSrNumber($this->t->id), 'client_id' => $this->client->id, 'project_site_id' => $this->site->id,
            'service_category_id' => $this->makeCategory()->id, 'priority' => 'medium', 'title' => 'Current job', 'status' => 'in_progress', 'source' => 'front_desk',
            'assigned_tech_user_id' => $tech->id, 'proof_rules_snapshot' => [],
        ]);

        return [$tech->fresh(), $job];
    }

    public function test_the_technician_scan_creates_through_the_service_and_the_operations_manager_is_told(): void
    {
        $cat = $this->checklistCategory();
        $asset = $this->makeAsset($cat);
        [$tech] = $this->punchedIn();

        $this->actingAs($tech)->get(route('technician.scan.create', $asset))->assertOk();
        $this->actingAs($tech)->post(route('technician.scan.store', $asset), [
            'token' => (string) session('scan_form_token'), 'service_category_id' => $cat->id, 'priority' => 'medium', 'title' => 'Scan raised', 'description' => 'x',
            'attachments' => [UploadedFile::fake()->image('p.jpg')],
        ])->assertRedirect();

        $sr = $this->latest();
        $this->assertSame('Scan raised', $sr->title);
        $this->assertSame('qr_scan', $sr->source);
        $this->assertSame($asset->id, $sr->primary_asset_id);
        $this->assertSame($this->u['team_lead']->id, $sr->team_lead_user_id);
        $this->assertNotNull($sr->form_template_version_id);
        $this->assertSame(1, DB::table('attachments')->where('attachable_id', $sr->id)->count());

        $told = DB::table('user_notifications')->where('tenant_id', $this->t->id)->where('event_key', 'qr.scan_request')->pluck('user_id')->all();
        $this->assertEqualsCanonicalizing([$this->u['team_lead']->id, $this->u['operations_manager']->id], $told, 'the Operations Manager is told (the role code was misspelled before)');
    }

    public function test_the_technician_scan_rules_still_hold(): void
    {
        $cat = $this->makeCategory();
        $asset = $this->makeAsset($cat);
        $decom = $this->makeAsset($cat, ['status' => 'decommissioned']);
        $elsewhere = $this->makeAsset($cat, ['project_site_id' => \App\Models\ProjectSite::withoutGlobalScopes()->create(['tenant_id' => $this->t->id, 'client_id' => $this->client->id, 'name' => 'Far'])->id]);
        $tech = $this->u['field_technician'];

        $this->actingAs($tech)->get(route('technician.scan.create', $asset))->assertRedirect(route('technician.scan.index'))->assertSessionHas('warning', 'Punch in on a job first, then scan the asset.');

        [$tech] = $this->punchedIn();
        $this->actingAs($tech)->get(route('technician.scan.create', $decom))->assertSessionHas('warning');
        $this->actingAs($tech)->get(route('technician.scan.create', $elsewhere))->assertSessionHas('warning', 'This asset is at a different site from the job you are punched in on.');
        $this->assertSame(1, ServiceRequest::withoutGlobalScopes()->where('tenant_id', $this->t->id)->count());
    }
}
