<?php

namespace Tests\Feature\Clients;

use App\Models\Role;
use App\Models\SecureLink;
use App\Models\User;
use Tests\Feature\Contracts\ContractsTestCase;

/** The Company Admin makes a one-time portal sign-in link for a client's portal user (Clients page, Portal access tab) and passes it on. */
class ClientPortalLinkTest extends ContractsTestCase
{
    protected function portalUser(string $code = 'client_admin', string $email = 'c@client.test', $client = null): User
    {
        Role::firstOrCreate(['tenant_id' => $this->t->id, 'code' => $code], ['name' => $code, 'is_standard' => false]);
        $u = $this->makeUser($this->t, $code, $email);
        $u->forceFill(['client_id' => ($client ?? $this->client)->id])->save();

        return $u->fresh();
    }

    protected function create(User $actor, User $target, $client = null)
    {
        return $this->actingAs($actor)->post($this->onHost($this->t, '/admin/clients/' . ($client ?? $this->client)->id . "/portal-link/{$target->id}"));
    }

    public function test_the_admin_gets_a_link_that_signs_the_client_in_once(): void
    {
        $admin  = $this->makeUser($this->t, 'company_admin', 'boss@co.test');
        $target = $this->portalUser();

        $this->create($admin, $target)->assertRedirect();
        $link = session('portal_link');
        $this->assertSame($target->name, $link['user']);
        $token = basename(parse_url($link['url'], PHP_URL_PATH));

        $this->app['auth']->guard('web')->logout();
        $this->get($this->onHost($this->t, "/client/sign-in/{$token}"))->assertRedirect();
        $this->assertAuthenticatedAs($target);
        $this->app['auth']->guard('web')->logout();
        $this->get($this->onHost($this->t, "/client/sign-in/{$token}"))->assertOk();   // the "used" page
        $this->assertGuest();
    }

    public function test_a_second_link_cancels_the_first(): void
    {
        $admin  = $this->makeUser($this->t, 'company_admin', 'boss@co.test');
        $target = $this->portalUser();

        $this->create($admin, $target);
        $this->create($admin, $target);

        $this->assertSame(1, SecureLink::where('user_id', $target->id)->where('purpose', 'client_sign_in')->whereNull('used_at')->count());
    }

    public function test_a_user_of_another_client_or_a_staff_user_is_a_404(): void
    {
        $admin = $this->makeUser($this->t, 'company_admin', 'boss@co.test');
        $other = $this->makeClient($this->t, 'Other client');

        $this->create($admin, $this->portalUser('client_admin', 'o@client.test', $other))->assertNotFound();
        $this->create($admin, $this->makeUser($this->t, 'company_admin', 'staff@co.test'))->assertNotFound();
    }

    public function test_a_client_user_cannot_make_a_link(): void
    {
        $a = $this->portalUser('client_user', 'a@client.test');
        $b = $this->portalUser('client_user', 'b@client.test');

        $this->assertContains($this->create($a, $b)->status(), [403, 404]);
        $this->assertSame(0, SecureLink::where('user_id', $b->id)->count());
    }

    public function test_the_tab_lists_portal_users_and_the_audit_row_has_no_token(): void
    {
        $admin  = $this->makeUser($this->t, 'company_admin', 'boss@co.test');
        $target = $this->portalUser();

        $html = $this->actingAs($admin)->get($this->onHost($this->t, '/admin/clients/' . $this->client->id . '/edit'))->assertOk()->getContent();
        $this->assertStringContainsString('Create sign-in link', $html);
        $this->assertStringContainsString($target->email, $html);

        $this->create($admin, $target);
        $token = basename(parse_url(session('portal_link')['url'], PHP_URL_PATH));
        $rows = \DB::table('activity_logs')->where('action', 'client.portal_link_created')->get();
        $this->assertCount(1, $rows);
        $this->assertStringNotContainsString($token, json_encode($rows));
    }
}
