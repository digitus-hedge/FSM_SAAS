<?php

namespace App\Services\Requests;

use App\Models\Asset;
use App\Models\Attachment;
use App\Models\ServiceCategory;
use App\Models\ServiceRequest;
use App\Models\SrStatusHistory;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Approval\ApprovalModes;
use App\Services\Contracts\ContractCoverage;
use App\Services\Forms\Checklists;
use App\Services\Sla\SlaClock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The one place a single Pending request is created for a client, site and category, with or without an asset
 * (docs/specs/Asset-QR-Reporting.md section 8). Three callers use it: the client's "Report a problem" and "Raise a request" forms,
 * the technician's scan, and the team lead's request form. The caller has already checked who may raise what.
 *
 * Steps: the optional daily limit, the request, the first status-history row, the SLA clock (only for Emergency or an already approved request),
 * the checklist of the category or asset, contract coverage, then the approval modes and the photos.
 * Multi-trade, batch and depot requests are the office form's own business and do not come through here.
 */
class RequestCreator
{
    /** At most this many requests a day for one client company, when the caller asks for the limit (the client forms). */
    public const DAILY_LIMIT = 30;

    /**
     * @param array $in client_id, project_site_id, service_category_id, priority, title, description?, client_po_reference?, source,
     *                  team_lead_user_id (an id, null, or 'category' = the team lead who covers the category), daily_limit? (bool)
     * @param array $files uploaded files (an invalid one is skipped)
     */
    public function create(User $actor, array $in, ?Asset $asset = null, array $files = []): ServiceRequest
    {
        $tenantId = (int) $actor->tenant_id;
        $cat = ServiceCategory::where('tenant_id', $tenantId)->findOrFail($in['service_category_id']);

        if (! empty($in['daily_limit'])) {
            $today = ServiceRequest::where('client_id', $in['client_id'])->whereDate('created_at', today())->count();
            abort_if($today >= self::DAILY_LIMIT, 422, 'Daily request limit reached for ' . Tenant::find($tenantId)?->name . '. Please try again tomorrow or contact your account manager.');
        }

        $teamLeadId = ($in['team_lead_user_id'] ?? null) === 'category'
            ? User::where('tenant_id', $tenantId)->whereNull('deactivated_at')
                ->whereHas('coveredCategories', fn ($q) => $q->where('service_categories.id', $cat->id))->orderBy('id')->value('id')
            : ($in['team_lead_user_id'] ?? null);

        $sr = DB::transaction(function () use ($actor, $in, $asset, $cat, $tenantId, $teamLeadId) {
            $sr = ServiceRequest::create([
                'tenant_id'              => $tenantId,
                'sr_number'              => ServiceRequest::nextSrNumber($tenantId),
                'client_id'              => $in['client_id'],
                'project_site_id'        => $in['project_site_id'],
                'service_category_id'    => $cat->id,
                'primary_asset_id'       => $asset?->id,
                'priority'               => $in['priority'],
                'title'                  => $in['title'],
                'description'            => $in['description'] ?? null,
                'client_po_reference'    => $in['client_po_reference'] ?? null,
                'service_mode'           => 'on_site',
                'source'                 => $in['source'],
                'coverage_type'          => 'out_of_coverage',
                'status'                 => 'pending',
                'billing_status'         => 'not_applicable',
                'invoice_mandatory'      => (bool) ($cat->invoice_mandatory ?? false),
                'enforce_geofence'       => false,
                'allow_signature_waiver' => false,
                'created_by_user_id'     => $actor->id,
                'proof_rules_snapshot'   => [
                    'require_before_photo'        => (bool) $cat->require_before_photo,
                    'require_after_photo'         => (bool) $cat->require_after_photo,
                    'require_signature'           => (bool) $cat->require_signature,
                    'require_checklist'           => (bool) $cat->require_checklist,
                    'require_per_asset_checklist' => (bool) $cat->require_per_asset_checklist,
                    'snapshot_at'                 => now()->toIso8601String(),
                    'category_code'               => $cat->code ?? null,
                ],
                'team_lead_user_id'      => $teamLeadId,
            ]);

            app(SlaClock::class)->startAtCreation($sr);
            SrStatusHistory::log($sr, null, 'pending', 'user', $actor->id);
            app(Checklists::class)->bind($sr, $cat, $asset);
            app(ContractCoverage::class)->onCreated($sr);

            return $sr;
        });

        // Automatic approval modes act now; "Finance and manager" opens its two approvals.
        app(ApprovalModes::class)->onCreated($sr->fresh(), $cat);

        foreach ($files as $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }
            Attachment::create([
                'tenant_id'           => $tenantId,
                'attachable_type'     => ServiceRequest::class,
                'attachable_id'       => $sr->id,
                'kind'                => 'sr_attachment',
                'storage_path'        => $file->store("sr/{$sr->id}/attachments", 'public'),
                'original_name'       => $file->getClientOriginalName(),
                'mime_type'           => $file->getMimeType(),
                'size_bytes'          => $file->getSize(),
                'captured_at'         => now(),
                'uploaded_by_user_id' => $actor->id,
                'client_event_uuid'   => (string) Str::uuid(),
            ]);
        }

        return $sr->fresh();
    }
}
