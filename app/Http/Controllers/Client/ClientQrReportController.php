<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\ServiceRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\NotificationService;
use App\Services\Requests\RequestCreator;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * A client scans an asset's QR label and reports a problem (docs/specs/Asset-QR-Reporting.md, Part A).
 * The checks run in the order of spec section 6; the request itself is made by the shared RequestCreator.
 */
class ClientQrReportController extends Controller
{
    private const CLIENT_CODES = ['client_user', 'client_admin', 'client_viewer'];

    /** Returns the asset, or a response that refuses. */
    private function gate(string $token): Asset|\Illuminate\Http\Response
    {
        $user   = auth()->user();
        $tenant = Tenant::current();
        abort_unless($tenant && in_array($user?->role?->code, self::CLIENT_CODES, true), 403);

        // 1 and 2: the plan (QR is Professional and above; so is the portal).
        if (! $tenant->hasFeature('assets_full')) {
            return $this->notice('This is not part of your plan', "Your company's current plan does not include this feature. Ask your administrator about upgrading to the Professional plan.", 403);
        }
        abort_unless(in_array($tenant->plan?->code, ['professional', 'enterprise'], true), 403);

        // 3 to 5: found in this company, the client's own, and for a viewer at a site in their scope. Every refusal looks the same.
        $asset = preg_match('/^[0-9a-f]{40}$/', $token)
            ? Asset::withoutGlobalScopes()->where('tenant_id', $user->tenant_id)->where('qr_hash', $token)->whereNull('deleted_at')->first()
            : null;
        $mine = $asset && $user->client_id && (int) $asset->client_id === (int) $user->client_id
            && ($user->role->code !== 'client_viewer' || in_array((int) $asset->project_site_id, array_map('intval', (array) $user->site_scope_json), true));
        if (! $mine) {
            return $this->notice('Not available', "This code isn't available to your account.", 404);
        }

        // 6
        if ($asset->is_decommissioned) {
            return $this->notice('Not in service', 'This asset is no longer in service, so a problem can\'t be reported for it. Please contact ' . $tenant->name . '.', 200);
        }

        $asset->load(['client' => fn ($q) => $q->withoutGlobalScopes(), 'site' => fn ($q) => $q->withoutGlobalScopes()]);

        return $asset;
    }

    private function notice(string $title, string $line, int $status)
    {
        return response()->view('client.qr.notice', ['title' => $title, 'line' => $line], $status);
    }

    /** Open requests of this asset, the same ones the client could see in the portal (a trade of a master is not one). */
    private function openRequests(Asset $asset)
    {
        return ServiceRequest::where('tenant_id', $asset->tenant_id)->where('primary_asset_id', $asset->id)->whereNull('parent_sr_id')
            ->whereNotIn('status', ['completed', 'cancelled'])->orderByDesc('id')->limit(3)->get();
    }

    public function show(string $token)
    {
        $asset = $this->gate($token);
        if (! $asset instanceof Asset) {
            return $asset;
        }

        // One-time token so a double tap cannot create two requests.
        $form = (string) Str::uuid();
        session(['client_qr_form_token' => $form]);

        return view('client.qr.report', [
            'asset'      => $asset,
            'token'      => $form,
            'open'       => $this->openRequests($asset),
        ]);
    }

    public function store(Request $request, string $token)
    {
        $asset = $this->gate($token);
        if (! $asset instanceof Asset) {
            return $asset;
        }
        $user = auth()->user();
        $open = $this->openRequests($asset);

        $rules = [
            'token'       => ['required', 'string'],
            'description' => ['required', 'string', 'min:3', 'max:2000'],
            'photos'      => ['nullable', 'array', 'max:10'],
            'photos.*'    => ['image', 'max:10240'],
        ];
        if ($open->isNotEmpty()) {
            $rules['confirm_different'] = ['accepted'];
        }
        $data = $request->validate($rules, [
            'description.required'      => 'Please describe the issue.',
            'photos.max'                => 'Up to 10 photos.',
            'confirm_different.accepted' => 'Please confirm this is a different problem, or open the existing request.',
        ]);

        // Double-tap guard: the token is used once.
        if (! hash_equals((string) session('client_qr_form_token'), $data['token'])) {
            return redirect()->route('portal.requests.index')->with('warning', 'That request was already sent.');
        }
        session()->forget('client_qr_form_token');

        $sr = app(RequestCreator::class)->create($user, [
            'client_id'           => $asset->client_id,
            'project_site_id'     => $asset->project_site_id,
            'service_category_id' => $asset->service_category_id,   // an asset always has a category (the column is required)
            'priority'            => 'medium', // clients can never set priority
            'title'               => $asset->name . ' — ' . $asset->site?->name,
            'description'         => $data['description'],
            'source'              => 'client_qr',
            'team_lead_user_id'   => 'category',
            'daily_limit'         => true,
        ], $asset, $request->file('photos', []));

        // Tell every active Operations Manager and the request's Team Lead.
        $svc        = app(NotificationService::class);
        $recipients = collect($svc->usersWithRole('operations_manager', $sr->tenant_id));
        if ($sr->team_lead_user_id && ($lead = User::withoutGlobalScopes()->where('tenant_id', $sr->tenant_id)->whereNull('deactivated_at')->find($sr->team_lead_user_id))) {
            $recipients->push($lead);
        }
        $recipients = $recipients->unique('id')->values();
        if ($recipients->isNotEmpty()) {
            $svc->notify('qr.client_report', $recipients, [
                'client'     => $asset->client?->name,
                'asset_name' => $asset->name,
                'sr_number'  => $sr->sr_number,
                'site'       => $asset->site?->name,
            ], \App\Support\TenantUrl::route($sr->tenant_id, 'service-requests.show', $sr), ['service_request_id' => $sr->id]);
        }

        app(AuditLogger::class)->log('service_requests.qr_reported', [
            'tenant_id' => $sr->tenant_id, 'item_type' => ServiceRequest::class, 'item_id' => $sr->id,
            'new'       => ['sr_number' => $sr->sr_number, 'asset_id' => $asset->id, 'user_id' => $user->id],
        ]);

        return redirect()->route('portal.requests.show', $sr)->with('success', 'Request raised — ' . $sr->sr_number);
    }
}
