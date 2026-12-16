<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\QuoteToken;
use App\Models\ServiceRequest;

/**
 * One /q/{token} URL serves two things:
 *  - a quote link sent to a client (public, token based), handled as before;
 *  - an asset QR code (staff of the same company; a client is sent on to the portal's "Report a problem" form).
 */
class QrController extends Controller
{
    public function resolve(string $token)
    {
        // Quote tokens keep working exactly as before.
        if (QuoteToken::where('token', $token)->exists()) {
            return app(PublicQuoteController::class)->show($token);
        }

        // Anything else is treated as an asset QR hash: sign-in required.
        // A visitor who is not signed in gets one neutral page whatever the code is: it shows no asset and no company detail,
        // so it cannot be used to find out whether a code exists (docs/specs/Asset-QR-Reporting.md section 6).
        if (! auth()->check()) {
            session(['url.intended' => url()->full()]);   // the staff button returns here after sign-in

            return view('public.qr.sign-in-choice', ['hash' => $token]);
        }

        $user = auth()->user();

        // A client goes to the "Report a problem" form of the portal (it makes its own checks).
        $clientCodes = ['client_user', 'client_admin', 'client_viewer'];
        if (in_array($user->role?->code, $clientCodes, true)) {
            return redirect()->route('portal.qr.report', $token);
        }
        abort_unless(\App\Services\Permissions\PermissionLevel::canView($user, 'asset.view'), 403);

        // QR pages are a Professional-and-above feature (assets_full).
        if (! $user->tenant?->hasFeature('assets_full')) {
            $layout = in_array($user->role?->code, ['field_technician', 'team_lead'], true) ? 'layouts.technician' : 'layouts.admin';
            return response()->view('errors.plan-feature', ['layout' => $layout], 403);
        }

        // Looked up by hash AND the signed-in user's own company, whatever the host is.
        $asset = Asset::withoutGlobalScopes()
            ->where('tenant_id', $user->tenant_id)
            ->where('qr_hash', $token)
            ->whereNull('deleted_at')
            ->first();
        abort_unless($asset, 404);

        $asset->load([
            'client'   => fn ($q) => $q->withoutGlobalScopes(),
            'site'     => fn ($q) => $q->withoutGlobalScopes(),
            'category' => fn ($q) => $q->withoutGlobalScopes(),
        ]);

        $recent = ServiceRequest::withoutGlobalScopes()
            ->where('tenant_id', $user->tenant_id)
            ->where('primary_asset_id', $asset->id)
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        // "Raise a request": team leads use their own screen, other staff the office form.
        // Technicians raise requests from the Field View scan screen (AST-08), not here.
        $raiseUrl = null;
        if (! $asset->is_decommissioned) {
            $code = $user->role?->code;
            if ($code === 'team_lead') {
                $raiseUrl = route('technician.team.desktop.requests.create', ['asset' => $asset->id]);
            } elseif ($code !== 'field_technician' && \App\Services\Permissions\PermissionLevel::canChange($user, 'sr.create')) {
                $raiseUrl = route('service-requests.create', ['asset' => $asset->id]);
            }
        }

        return view('admin.assets.qr-landing', [
            'asset'     => $asset,
            'recent'    => $recent,
            'canManage' => \App\Services\Permissions\PermissionLevel::canChange($user, 'asset.manage'),
            'raiseUrl'  => $raiseUrl,
        ]);
    }
}