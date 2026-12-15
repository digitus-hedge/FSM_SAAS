<?php

namespace Tests\Feature\Clients;

use App\Models\Client;
use App\Models\ClientContact;
use App\Models\ProjectSite;
use App\Models\Tenant;
use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Currency\BillingTestCase;

/** QA T-02 (billing address), T-12 (primary contact from the client form), T-13 (+ Add site from a client page). */
class ClientFormFixesTest extends BillingTestCase
{
    private Tenant $t;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->t     = $this->makeTenant(slug: 'cf');
        $this->admin = $this->makeUser($this->t, 'company_admin');
    }

    private function payload(array $extra = []): array
    {
        return array_merge(['name' => 'Gamma Co', 'payment_terms_days' => 30], $extra);
    }

    private function newClient(array $extra = []): Client
    {
        $this->actingAs($this->admin)->post(route('admin.clients.store'), $this->payload($extra))->assertSessionHasNoErrors();

        return Client::where('name', 'Gamma Co')->firstOrFail();
    }

    #[Test]
    public function billing_address_saves_in_its_own_field_and_tax_id_is_untouched(): void
    {
        $c = $this->newClient(['tax_id' => 'GSTIN12345', 'billing_address' => "12 Main Street, 3rd Floor\nDubai"]);

        $this->assertSame('GSTIN12345', $c->tax_id);
        $this->assertSame("12 Main Street, 3rd Floor\nDubai", $c->billing_address);

        $this->actingAs($this->admin)->put(route('admin.clients.update', $c), $this->payload(['tax_id' => 'GSTIN12345', 'billing_address' => 'New Road 5']))->assertSessionHasNoErrors();
        $c->refresh();
        $this->assertSame('GSTIN12345', $c->tax_id);
        $this->assertSame('New Road 5', $c->billing_address);
    }

    #[Test]
    public function the_client_page_shows_the_billing_address_in_its_own_input(): void
    {
        $c = $this->newClient(['billing_address' => 'Harbour Building, Floor 2']);

        $html = $this->actingAs($this->admin)->get(route('admin.clients.edit', $c))->assertOk()->getContent();
        $this->assertStringContainsString('name="billing_address"', $html);
        $this->assertStringContainsString('Harbour Building, Floor 2', $html);
        $this->assertSame(1, substr_count($html, 'name="tax_id"'));
    }

    #[Test]
    public function contact_person_and_email_create_the_primary_contact(): void
    {
        $c = $this->newClient(['contact_person' => 'Sara Khan', 'email' => 'sara.gamma.qa@gmail.com', 'phone' => '+971501234567']);

        $contacts = ClientContact::where('client_id', $c->id)->get();
        $this->assertCount(1, $contacts);
        $this->assertSame('Sara Khan', $contacts[0]->name);
        $this->assertSame('sara.gamma.qa@gmail.com', $contacts[0]->email);
        $this->assertTrue($contacts[0]->is_primary);
        $this->assertTrue($contacts[0]->is_active);
    }

    #[Test]
    public function a_name_only_contact_has_no_email_and_nothing_is_made_when_both_are_blank(): void
    {
        $c = $this->newClient(['contact_person' => 'Omar']);
        $this->assertNull(ClientContact::where('client_id', $c->id)->first()->email);

        $d = Client::create(['tenant_id' => $this->t->id, 'client_code' => 'CL-9001', 'name' => 'Blank Co', 'payment_terms_days' => 30, 'is_active' => true]);
        $this->actingAs($this->admin)->put(route('admin.clients.update', $d), ['name' => 'Blank Co', 'payment_terms_days' => 30])->assertSessionHasNoErrors();
        $this->assertSame(0, ClientContact::where('client_id', $d->id)->count());
    }

    #[Test]
    public function an_existing_contact_is_never_changed_or_duplicated(): void
    {
        $c = $this->newClient(['contact_person' => 'Sara Khan', 'email' => 'sara.gamma.qa@gmail.com']);

        $this->actingAs($this->admin)->put(route('admin.clients.update', $c), $this->payload(['contact_person' => 'Someone Else', 'email' => 'else.gamma.qa@gmail.com']))->assertSessionHasNoErrors();

        $contacts = ClientContact::where('client_id', $c->id)->get();
        $this->assertCount(1, $contacts);
        $this->assertSame('sara.gamma.qa@gmail.com', $contacts[0]->email);
    }

    #[Test]
    public function add_site_from_a_client_page_preselects_the_client_and_returns_to_it(): void
    {
        $a = $this->makeClient($this->t, 'Alpha');
        $b = $this->makeClient($this->t, 'Beta');

        // The client page link carries the client and the return marker.
        $page = $this->actingAs($this->admin)->get(route('admin.clients.edit', $b))->getContent();
        $this->assertStringContainsString('return_to=client', $page);

        $form = $this->actingAs($this->admin)->get(route('admin.sites.create', ['client_id' => $b->id, 'return_to' => 'client']))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<option value="' . $b->id . '"\s+selected/', $form);
        $this->assertDoesNotMatchRegularExpression('/<option value="' . $a->id . '"\s+selected/', $form);
        $this->assertStringContainsString('name="return_to" value="client"', $form);

        $this->actingAs($this->admin)->post(route('admin.sites.store'), ['name' => 'Tower 1', 'site_type' => 'client_site', 'client_id' => $b->id, 'return_to' => 'client'])
            ->assertRedirect(route('admin.clients.edit', $b) . '#sites');
        $this->assertSame(1, ProjectSite::where('client_id', $b->id)->count());
    }

    #[Test]
    public function without_the_marker_the_site_form_still_returns_to_the_sites_list(): void
    {
        $b = $this->makeClient($this->t, 'Beta');

        $this->actingAs($this->admin)->post(route('admin.sites.store'), ['name' => 'Tower 2', 'site_type' => 'client_site', 'client_id' => $b->id])
            ->assertRedirect(route('admin.sites.index'));
    }
}
