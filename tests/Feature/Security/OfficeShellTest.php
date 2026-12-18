<?php

namespace Tests\Feature\Security;

use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Currency\BillingTestCase;

/**
 * The office shell (layouts/admin.blade.php, public/css/admin.css): the same menu and permission checks as before,
 * now with the top bar, the phone dock and the "More" sheet that holds the full menu.
 */
class OfficeShellTest extends BillingTestCase
{
    #[Test]
    public function the_office_shell_has_the_sidebar_top_bar_and_phone_dock(): void
    {
        $t = $this->makeTenant(slug: 'shell');
        $admin = $this->makeUser($t, 'company_admin');

        $html = $this->actingAs($admin)->get($this->onHost($t, '/admin/clients'))->assertOk()->getContent();

        $this->assertStringContainsString('css/admin.css', $html);
        $this->assertStringContainsString('class="side"', $html);
        $this->assertStringContainsString('class="topbar"', $html);
        $this->assertStringContainsString('class="dockbar"', $html);
        $this->assertStringContainsString('id="sideOpen"', $html);
        $this->assertFileExists(public_path('css/admin.css'));
    }

    #[Test]
    public function the_menu_still_follows_the_signed_matrix(): void
    {
        $t = $this->makeTenant(slug: 'shell2');
        $desk = $this->makeUser($t, 'front_desk');
        $finance = $this->makeUser($t, 'finance');

        // Front Desk has no settings.manage: no Setup section in the menu; Finance has no sr.assign: no Calendar in the dock.
        $html = $this->actingAs($desk)->get($this->onHost($t, '/admin/clients'))->assertOk()->getContent();
        $this->assertStringNotContainsString('Company settings', $html);

        $html = $this->actingAs($finance)->get($this->onHost($t, '/admin/clients'))->assertOk()->getContent();
        $this->assertStringNotContainsString('aria-label="Calendar"', $html);
    }
}
