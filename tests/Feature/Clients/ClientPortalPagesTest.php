<?php

namespace Tests\Feature\Clients;

use App\Models\Role;
use App\Models\User;
use Tests\Feature\Contracts\ContractsTestCase;

/** The redesigned portal shell (docs/specs/Client-Portal.md section 10): every page opens inside it, with the menu the role is allowed. */
class ClientPortalPagesTest extends ContractsTestCase
{
    protected function portalUser(string $code): User
    {
        Role::firstOrCreate(['tenant_id' => $this->t->id, 'code' => $code], ['name' => $code, 'is_standard' => false]);
        $u = $this->makeUser($this->t, $code, $code . '@portal.test');
        $u->forceFill(['client_id' => $this->client->id])->save();

        return $u->fresh();
    }

    protected function open(User $u, string $path)
    {
        return $this->actingAs($u)->get($this->onHost($this->t, $path));
    }

    public function test_every_page_opens_in_the_portal_shell(): void
    {
        $admin = $this->portalUser('client_admin');
        foreach (['/portal', '/portal/requests', '/portal/requests?tab=all&q=abc', '/portal/requests/raise', '/portal/quotes', '/portal/invoices', '/portal/more'] as $path) {
            $html = $this->open($admin, $path)->assertOk()->getContent();
            $this->assertStringContainsString('class="shell"', $html, $path);
            $this->assertStringContainsString('Powered by aiywah', $html, $path);
        }
    }

    public function test_a_viewer_has_no_raise_button_and_no_contracts_menu(): void
    {
        $viewer = $this->portalUser('client_viewer');
        $html = $this->open($viewer, '/portal')->assertOk()->getContent();

        $this->assertStringNotContainsString('portal/requests/raise', $html);
        $this->assertStringNotContainsString('portal/contracts', $html);
    }
}
