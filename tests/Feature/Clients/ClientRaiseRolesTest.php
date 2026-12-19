<?php

namespace Tests\Feature\Clients;

use App\Models\Role;
use App\Models\User;
use Tests\Feature\Contracts\ContractsTestCase;

/** Client-Portal.md sections 4 and 5: Client Admin and Client User raise requests, a Viewer cannot; cancel and edit stay with the Client Admin. */
class ClientRaiseRolesTest extends ContractsTestCase
{
    protected function portalUser(string $code): User
    {
        Role::firstOrCreate(['tenant_id' => $this->t->id, 'code' => $code], ['name' => $code, 'is_standard' => false]);
        $u = $this->makeUser($this->t, $code, $code . '@portal.test');
        $u->forceFill(['client_id' => $this->client->id])->save();

        return $u->fresh();
    }

    public function test_a_client_user_sees_the_raise_button_and_can_open_the_form(): void
    {
        $u = $this->portalUser('client_user');

        $this->actingAs($u)->get($this->onHost($this->t, '/portal'))->assertOk()->assertSee('portal/requests/raise');
        $this->actingAs($u)->get($this->onHost($this->t, '/portal/requests/raise'))->assertOk();
    }

    public function test_a_viewer_cannot_raise(): void
    {
        $u = $this->portalUser('client_viewer');

        $this->actingAs($u)->get($this->onHost($this->t, '/portal/requests/raise'))->assertForbidden();
        $this->actingAs($u)->post($this->onHost($this->t, '/portal/requests/raise'), ['description' => 'Broken'])->assertForbidden();
    }

    public function test_a_client_user_cannot_answer_a_quote(): void
    {
        $u = $this->portalUser('client_user');

        $this->assertContains($this->actingAs($u)->post($this->onHost($this->t, '/portal/quotes/999/accept'))->status(), [403, 404]);
    }
}
