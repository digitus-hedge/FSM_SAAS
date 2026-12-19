<?php

namespace Tests\Feature\Requests;

use App\Models\Contract;
use App\Models\ServiceRequest;
use App\Models\SrStatusHistory;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Forms\FormsTestCase;

/** Staff-side fixes: the client is fixed once a technician is assigned, a cancelled request is read-only, edits are recorded, filters given as a list do not crash. */
class RequestEditRulesTest extends FormsTestCase
{
    private function editBody(ServiceRequest $sr, array $over = []): array
    {
        return array_merge([
            'client_id' => $sr->client_id, 'project_site_id' => $sr->project_site_id, 'service_category_id' => $sr->service_category_id,
            'priority' => $sr->priority, 'title' => $sr->title,
        ], $over);
    }

    public function test_the_client_cannot_change_once_a_technician_is_assigned(): void
    {
        $sr    = $this->raise($this->makeCategory());
        $other = $this->makeClient($this->t);
        $sr->forceFill(['status' => 'assigned', 'assigned_tech_user_id' => $this->u['field_technician']->id])->save();

        $this->as('operations_manager')->put(route('service-requests.update', $sr), $this->editBody($sr, ['client_id' => $other->id]))
            ->assertSessionHasErrors('client_id');
        $this->assertSame($this->client->id, $sr->fresh()->client_id);
    }

    public function test_an_edit_is_written_to_history_and_the_audit_log(): void
    {
        $sr = $this->raise($this->makeCategory());

        $this->as('operations_manager')->put(route('service-requests.update', $sr), $this->editBody($sr, ['title' => 'New title']))->assertSessionHasNoErrors()->assertRedirect(route('service-requests.index'));

        $this->assertSame('New title', $sr->fresh()->title);
        $row = SrStatusHistory::where('service_request_id', $sr->id)->latest('id')->first();
        $this->assertSame('details_edited', $row->meta_json['event']);
        $this->assertSame('Details edited', $row->title());
        $this->assertTrue(DB::table('activity_logs')->where('action', 'service_request.edited')->exists());
    }

    public function test_a_cancelled_request_cannot_be_edited(): void
    {
        $sr = $this->raise($this->makeCategory());
        $sr->forceFill(['status' => 'cancelled'])->save();

        $this->as('operations_manager')->get(route('service-requests.edit', $sr))->assertForbidden();
        $this->as('operations_manager')->put(route('service-requests.update', $sr), $this->editBody($sr, ['title' => 'Changed']))->assertForbidden();
        $this->assertNotSame('Changed', $sr->fresh()->title);
    }

    public function test_a_filter_sent_as_a_list_does_not_crash_the_list_pages(): void
    {
        $this->raise($this->makeCategory());

        foreach (['service-requests.index' => ['status' => ['x'], 'q' => ['x'], 'priority' => ['x']], 'admin.clients.index' => ['q' => ['x']], 'admin.sites.index' => ['q' => ['x']]] as $name => $query) {
            $this->as('operations_manager')->get(route($name, $query))->assertOk();
        }
    }

    public function test_a_maintenance_schedule_cannot_pin_another_clients_contract(): void
    {
        $this->t->plan->forceFill(['features' => array_merge($this->t->plan->features, ['contracts' => true, 'pm_time' => true])])->save();
        $other = $this->makeClient($this->t);
        $c     = new Contract();
        $c->forceFill(['tenant_id' => $this->t->id, 'contract_number' => 'CT-X', 'client_id' => $other->id, 'contract_type' => 'amc',
            'start_date' => '2026-01-01', 'end_date' => '2027-12-31', 'status' => 'active'])->save();
        $cat = $this->makeCategory();

        $this->as('operations_manager')->post(route('admin.maintenance.store'), [
            'name' => 'Pumps', 'project_site_id' => $this->site->id, 'service_category_id' => $cat->id, 'asset_ids' => [$this->makeAsset($cat)->id],
            'frequency' => 'monthly', 'first_due_date' => '2026-12-01', 'lead_days' => 7, 'priority' => 'medium', 'contract_id' => $c->id,
        ])->assertSessionHas('error', 'This contract belongs to another client than the site.');
    }

    public function test_a_tax_rate_over_100_is_refused(): void
    {
        $this->as('company_admin')->post(route('admin.tax-rates.store'), ['name' => 'Bad', 'rate_percent' => 150])->assertSessionHasErrors('rate_percent');
    }
}
