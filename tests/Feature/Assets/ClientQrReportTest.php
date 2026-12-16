<?php

namespace Tests\Feature\Assets;

use App\Models\Asset;
use App\Models\Client;
use App\Models\ClientContact;
use App\Models\ProjectSite;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Asset-QR-Reporting spec, Part A: a signed-in client scans an asset QR label and reports a problem.
 */
class ClientQrReportTest extends AssetsTestCase
{
    private array $c = [];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['client_admin' => 'Client Admin', 'client_viewer' => 'Client Viewer'] as $code => $name) {
            Role::firstOrCreate(['tenant_id' => $this->t->id, 'code' => $code], ['name' => $name, 'is_standard' => false]);
        }
        foreach (['client_admin', 'client_user', 'client_viewer'] as $code) {
            $this->c[$code] = $this->makeUser($this->t, $code, "$code@client.test");
            $this->c[$code]->forceFill(['client_id' => $this->client->id, 'site_scope_json' => $code === 'client_viewer' ? [$this->site->id] : null])->save();
        }
        Storage::fake('public');
    }

    private function asClient(string $code = 'client_admin')
    {
        return $this->actingAs($this->c[$code]->fresh());
    }

    private function formToken(string $code, Asset $asset): string
    {
        $this->asClient($code)->get($this->host('/portal/report/' . $asset->qr_hash))->assertOk();

        return (string) session('client_qr_form_token');
    }

    private function report(string $code, Asset $asset, array $extra = [])
    {
        $token = $this->formToken($code, $asset);

        return $this->asClient($code)->post($this->host('/portal/report/' . $asset->qr_hash), array_merge(['token' => $token, 'description' => 'It leaks'], $extra));
    }

    private function latest(): ?ServiceRequest
    {
        return ServiceRequest::withoutGlobalScopes()->where('tenant_id', $this->t->id)->orderByDesc('id')->first();
    }

    /* ---------- before and after sign-in ---------- */

    public function test_a_visitor_who_is_not_signed_in_sees_a_neutral_page_with_two_sign_in_buttons(): void
    {
        $asset = $this->makeAsset(null, ['name' => 'Secret chiller']);

        foreach ([$asset->qr_hash, str_repeat('a', 40)] as $hash) {
            $html = $this->get($this->host('/q/' . $hash))->assertOk()->assertSee('Sign in to continue')->assertSee('Staff sign in')->assertSee('Client sign in')->getContent();
            $this->assertStringNotContainsString('Secret chiller', $html);
            $this->assertStringNotContainsString($asset->asset_code, $html);
            $this->assertStringNotContainsString($this->t->name, $html);
            $this->assertStringContainsString('next=' . urlencode('/q/' . $hash), $html);
        }
        $this->assertGuest();
    }

    public function test_a_signed_in_client_is_sent_to_the_report_form_not_a_403(): void
    {
        $asset = $this->makeAsset();

        foreach (['client_admin', 'client_user', 'client_viewer'] as $code) {
            $this->asClient($code)->get($this->host('/q/' . $asset->qr_hash))->assertRedirect($this->host('/portal/report/' . $asset->qr_hash));
        }
    }

    public function test_the_form_shows_the_asset_fixed_and_a_send_button(): void
    {
        $asset = $this->makeAsset(null, ['name' => 'Roof chiller', 'location_within_site' => 'Plant room 2']);

        $this->asClient()->get($this->host('/portal/report/' . $asset->qr_hash))->assertOk()
            ->assertSee('Report a problem')->assertSee($asset->asset_code)->assertSee('Roof chiller')->assertSee($this->site->name)->assertSee('Plant room 2')
            ->assertSee('Send report')->assertDontSee('name="priority"', false)->assertDontSee('name="service_category_id"', false);
    }

    /* ---------- who may report, and the refusals ---------- */

    public function test_all_three_client_roles_can_report(): void
    {
        foreach (['client_admin', 'client_user', 'client_viewer'] as $code) {
            $asset = $this->makeAsset();
            $this->report($code, $asset)->assertRedirect();
            $sr = $this->latest();
            $this->assertSame($asset->id, $sr->primary_asset_id);
            $this->assertSame($this->c[$code]->id, $sr->created_by_user_id);
        }
    }

    public function test_the_request_is_pending_client_qr_medium_and_has_no_clock_until_it_is_approved(): void
    {
        $asset = $this->makeAsset(null, ['name' => 'Roof chiller']);
        $res = $this->report('client_admin', $asset, ['photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]]);

        $sr = $this->latest();
        $res->assertRedirect(route('portal.requests.show', $sr));
        $this->assertSame('pending', $sr->status);
        $this->assertSame('client_qr', $sr->source);
        $this->assertSame('medium', $sr->priority);
        $this->assertSame($this->client->id, $sr->client_id);
        $this->assertSame($this->site->id, $sr->project_site_id);
        $this->assertSame($asset->service_category_id, $sr->service_category_id);
        $this->assertSame('Roof chiller — ' . $this->site->name, $sr->title);
        $this->assertSame('It leaks', $sr->description);
        $this->assertNull($sr->sla_resolution_due_at);
        $this->assertSame(1, DB::table('sr_status_history')->where('service_request_id', $sr->id)->where('to_status', 'pending')->count());
        $this->assertSame(2, DB::table('attachments')->where('attachable_id', $sr->id)->where('kind', 'sr_attachment')->count());
        $this->assertSame(1, $this->audits('service_requests.qr_reported'));
    }

    public function test_the_team_lead_of_the_category_is_set(): void
    {
        $asset = $this->makeAsset();
        DB::table('service_category_team_leads')->insert(['tenant_id' => $this->t->id, 'service_category_id' => $asset->service_category_id, 'team_lead_user_id' => $this->u['team_lead']->id, 'created_at' => now(), 'updated_at' => now()]);

        $this->report('client_admin', $asset)->assertRedirect();

        $this->assertSame($this->u['team_lead']->id, $this->latest()->team_lead_user_id);
    }

    public function test_a_viewer_can_report_only_for_a_site_in_their_scope(): void
    {
        $other = $this->second();
        $outside = $this->makeAsset(null, ['project_site_id' => $other->id, 'name' => 'Other site chiller']);

        $this->asClient('client_viewer')->get($this->host('/portal/report/' . $outside->qr_hash))->assertNotFound()->assertSee('Not available')->assertDontSee('Other site chiller');
        $this->assertSame(0, ServiceRequest::withoutGlobalScopes()->where('tenant_id', $this->t->id)->count());

        $this->asClient('client_admin')->get($this->host('/portal/report/' . $outside->qr_hash))->assertOk();
    }

    public function test_another_clients_asset_another_companys_code_and_bad_codes_all_look_the_same(): void
    {
        $theirClient = Client::withoutGlobalScopes()->create(['tenant_id' => $this->t->id, 'client_code' => 'C9', 'name' => 'Other Client']);
        $theirSite = ProjectSite::withoutGlobalScopes()->create(['tenant_id' => $this->t->id, 'client_id' => $theirClient->id, 'name' => 'Their site']);
        $theirs = $this->makeAsset(null, ['client_id' => $theirClient->id, 'project_site_id' => $theirSite->id, 'name' => 'Their chiller']);

        $other = $this->makeTenant(slug: 'other');
        $foreign = Asset::withoutGlobalScopes()->create(['tenant_id' => $other->id, 'client_id' => $this->makeClient($other)->id,
            'project_site_id' => ProjectSite::withoutGlobalScopes()->create(['tenant_id' => $other->id, 'name' => 'Far site'])->id, 'service_category_id' => $this->makeCategory()->id, 'name' => 'Foreign chiller', 'status' => 'active']);

        foreach ([$theirs->qr_hash, $foreign->qr_hash, str_repeat('a', 40), 'not-a-hash'] as $hash) {
            $this->asClient()->get($this->host('/portal/report/' . $hash))->assertNotFound()->assertSee("This code isn't available to your account.")
                ->assertDontSee('Their chiller')->assertDontSee('Foreign chiller');
            $this->asClient()->post($this->host('/portal/report/' . $hash), ['token' => 'x', 'description' => 'abc'])->assertNotFound();
        }
        $this->assertSame(0, ServiceRequest::withoutGlobalScopes()->where('tenant_id', $this->t->id)->count());
    }

    public function test_a_decommissioned_asset_shows_a_page_and_no_form(): void
    {
        $asset = $this->makeAsset(null, ['status' => 'decommissioned']);

        $this->asClient()->get($this->host('/portal/report/' . $asset->qr_hash))->assertOk()->assertSee('no longer in service')->assertSee($this->t->name)->assertDontSee('Send report');
        $this->asClient()->post($this->host('/portal/report/' . $asset->qr_hash), ['token' => 'x', 'description' => 'abc'])->assertOk();
        $this->assertSame(0, ServiceRequest::withoutGlobalScopes()->where('tenant_id', $this->t->id)->count());
    }

    public function test_staff_cannot_use_the_client_form_and_the_plan_gates_apply(): void
    {
        $asset = $this->makeAsset();
        $this->as('operations_manager')->get($this->host('/portal/report/' . $asset->qr_hash))->assertForbidden();

        $this->setAssetPlan(false);
        $this->asClient()->get($this->host('/portal/report/' . $asset->qr_hash))->assertForbidden()->assertSee('not part of your plan');

        $this->setAssetPlan(true);
        $this->t->plan->forceFill(['code' => 'starter'])->save();
        $this->asClient()->get($this->host('/portal/report/' . $asset->qr_hash))->assertForbidden();
    }

    /* ---------- open requests, double send, daily limit ---------- */

    public function test_an_open_request_for_the_asset_must_be_confirmed(): void
    {
        $asset = $this->makeAsset();
        $this->report('client_admin', $asset)->assertRedirect();
        $first = $this->latest();

        $this->asClient()->get($this->host('/portal/report/' . $asset->qr_hash))->assertOk()
            ->assertSee('A problem was already reported for this asset and is still open')->assertSee($first->sr_number)->assertSee('Yes, this is a different problem.');

        $this->report('client_admin', $asset)->assertSessionHasErrors(['confirm_different' => 'Please confirm this is a different problem, or open the existing request.']);
        $this->assertSame(1, ServiceRequest::withoutGlobalScopes()->where('tenant_id', $this->t->id)->count());

        $this->report('client_admin', $asset, ['confirm_different' => 1])->assertRedirect();
        $this->assertSame(2, ServiceRequest::withoutGlobalScopes()->where('tenant_id', $this->t->id)->count());
    }

    public function test_a_completed_request_does_not_trigger_the_notice(): void
    {
        $asset = $this->makeAsset();
        $this->report('client_admin', $asset)->assertRedirect();
        $this->latest()->forceFill(['status' => 'completed'])->save();

        $this->asClient()->get($this->host('/portal/report/' . $asset->qr_hash))->assertOk()->assertDontSee('was already reported');
        $this->report('client_admin', $asset)->assertRedirect();
    }

    public function test_a_double_send_creates_one_request(): void
    {
        $asset = $this->makeAsset();
        $token = $this->formToken('client_admin', $asset);
        $body = ['token' => $token, 'description' => 'It leaks'];

        $this->asClient()->post($this->host('/portal/report/' . $asset->qr_hash), $body)->assertRedirect();
        $this->asClient()->post($this->host('/portal/report/' . $asset->qr_hash), $body + ['confirm_different' => 1])->assertRedirect()->assertSessionHas('warning', 'That request was already sent.');

        $this->assertSame(1, ServiceRequest::withoutGlobalScopes()->where('tenant_id', $this->t->id)->count());
    }

    public function test_the_daily_limit_of_30_applies(): void
    {
        $asset = $this->makeAsset();
        for ($i = 0; $i < 30; $i++) {
            ServiceRequest::withoutGlobalScopes()->create([
                'tenant_id' => $this->t->id, 'sr_number' => ServiceRequest::nextSrNumber($this->t->id), 'client_id' => $this->client->id, 'project_site_id' => $this->site->id,
                'service_category_id' => $asset->service_category_id, 'priority' => 'low', 'title' => 'x', 'status' => 'completed', 'source' => 'front_desk', 'proof_rules_snapshot' => [],
            ]);
        }

        $this->report('client_admin', $asset)->assertStatus(422);
        $this->assertSame(30, ServiceRequest::withoutGlobalScopes()->where('tenant_id', $this->t->id)->count());
    }

    /* ---------- messages ---------- */

    public function test_the_operations_managers_and_the_team_lead_are_told_and_the_company_admin_is_not(): void
    {
        $asset = $this->makeAsset(null, ['name' => 'Roof chiller']);
        DB::table('service_category_team_leads')->insert(['tenant_id' => $this->t->id, 'service_category_id' => $asset->service_category_id, 'team_lead_user_id' => $this->u['team_lead']->id, 'created_at' => now(), 'updated_at' => now()]);

        $this->report('client_admin', $asset)->assertRedirect();
        $sr = $this->latest();

        $rows = DB::table('user_notifications')->where('tenant_id', $this->t->id)->where('event_key', 'qr.client_report')->get();
        $this->assertEqualsCanonicalizing([$this->u['operations_manager']->id, $this->u['team_lead']->id], $rows->pluck('user_id')->all());
        $this->assertSame($this->client->name . ' reported a problem on Roof chiller: ' . $sr->sr_number, $rows->first()->title);
        $this->assertSame($this->site->name . ". Reported from the asset's QR code. Waiting for approval.", $rows->first()->body);
        $this->assertSame('/service-requests/' . $sr->id, $rows->first()->url);
    }

    public function test_the_client_contact_gets_one_created_email(): void
    {
        ClientContact::withoutGlobalScopes()->create(['tenant_id' => $this->t->id, 'client_id' => $this->client->id, 'name' => 'Pat', 'email' => 'pat@client.test', 'is_primary' => true, 'is_active' => true]);
        $asset = $this->makeAsset();

        $this->report('client_admin', $asset)->assertRedirect();

        $this->assertSame(1, DB::table('message_logs')->where('tenant_id', $this->t->id)->where('event_key', 'sr.created')->count());
    }

    /* ---------- approval ---------- */

    public function test_an_automatic_approval_mode_approves_a_qr_report_at_once(): void
    {
        $cat = $this->makeCategory(['approval_mode' => 'always_auto']);
        $asset = $this->makeAsset($cat);

        $this->report('client_admin', $asset)->assertRedirect();

        $this->assertSame('approved', $this->latest()->status);
    }

    /* ---------- the sign-in return ---------- */

    public function test_the_client_sign_in_page_keeps_a_valid_next_and_drops_a_bad_one(): void
    {
        $hash = str_repeat('a1', 20);

        $this->get($this->host('/client/sign-in?next=' . urlencode('/q/' . $hash)))->assertOk()->assertSee('name="next" value="/q/' . $hash . '"', false);
        foreach (['/q/short', 'https://evil.test/q/' . $hash, '//evil.test', '/portal', '/q/' . strtoupper($hash)] as $bad) {
            $this->get($this->host('/client/sign-in?next=' . urlencode($bad)))->assertOk()->assertDontSee('name="next"', false);
        }
    }

    public function test_the_emailed_link_returns_the_client_to_the_form_and_ignores_a_bad_next(): void
    {
        $asset = $this->makeAsset();
        $links = app(\App\Services\Auth\SecureLinkService::class);

        $token = $links->create($this->c['client_admin'], 'client_sign_in', 60);
        $this->get($this->host('/client/sign-in/' . $token . '?next=' . urlencode('/q/' . $asset->qr_hash)))->assertRedirect($this->host('/q/' . $asset->qr_hash));

        auth()->logout();
        $token = $links->create($this->c['client_admin'], 'client_sign_in', 60);
        $this->get($this->host('/client/sign-in/' . $token . '?next=' . urlencode('https://evil.test/')))->assertRedirect(route('portal.dashboard'));
    }
}
