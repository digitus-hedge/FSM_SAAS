<?php

namespace Tests\Feature\Platform;

use App\Models\PlatformUser;
use App\Models\Tenant;
use Tests\Feature\Forms\FormsTestCase;

/** The platform console pages use the structured console layout (layouts.platform): shell, nav, dialogs, no company chrome. */
class ConsolePagesTest extends FormsTestCase
{
    private ?PlatformUser $owner = null;

    private function owner(): PlatformUser
    {
        return $this->owner ??= PlatformUser::create(['name' => 'Swalih Owner', 'email' => 'console-owner@aiywah.test', 'password' => 'password', 'platform_role' => 'owner', 'two_factor_confirmed_at' => now()]);
    }

    private function open(string $route)
    {
        Tenant::setCurrent(null);

        return $this->actingAs($this->owner(), 'platform')->get(route($route));
    }

    public function test_workspaces_page_uses_the_console_layout(): void
    {
        $this->open('admin.workspaces')->assertOk()
            ->assertSee('Platform console')->assertSee('css/platform.css', false)
            ->assertSee('Two-factor sign-in')->assertSee('Devices')
            ->assertSee('id="dlg-suspend"', false)
            ->assertSee($this->t->name);
    }

    public function test_new_workspace_form_keeps_every_field(): void
    {
        $r = $this->open('admin.tenants.create')->assertOk()->assertSee('css/platform.css', false);
        foreach (['name', 'slug', 'plan_id', 'country', 'base_currency', 'timezone', 'start_as', 'trial_ends_on', 'contact_email', 'primary_color', 'first_admin_name', 'first_admin_email'] as $f) {
            $r->assertSee('name="' . $f . '"', false);
        }
    }

    public function test_account_pages_use_the_console_layout(): void
    {
        $this->open('platform.two-factor.setup')->assertOk()->assertSee('css/platform.css', false)->assertSee('Two-factor sign-in');
        $this->open('platform.profile.devices.index')->assertOk()->assertSee('css/platform.css', false)->assertSee('Devices');
    }

    public function test_dashboard_shows_real_figures_and_no_data_notes(): void
    {
        $this->open('admin.dashboard')->assertOk()
            ->assertSee('Swalih')->assertSee('Active workspaces')->assertSee('Tenants by plan')
            ->assertSee('Requests handled per day')->assertSee('Usage against plan limits')
            ->assertSee('Recurring revenue')->assertSee('No data yet')->assertSee('Recent platform events');
    }

    public function test_audit_log_page_opens(): void
    {
        $this->open('admin.audit')->assertOk()->assertSee('Audit log');
    }
}
