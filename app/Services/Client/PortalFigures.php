<?php

namespace App\Services\Client;

use App\Models\{Contract, Invoice, Quote, ServiceRequest, Tenant, User};

/**
 * The few numbers the client portal shows (menu badges and the dashboard). Same scope as ClientPortalController:
 * the client's own company records, and for a Client Viewer only the sites in their scope.
 */
class PortalFigures
{
    public function __construct(private User $user) {}

    private function siteIds(): ?array
    {
        return $this->user->role?->code === 'client_viewer' ? ($this->user->site_scope_json ?: [0]) : null;
    }

    private function requests()
    {
        $q = ServiceRequest::where('tenant_id', $this->user->tenant_id)->where('client_id', $this->user->client_id ?? 0)->whereNull('parent_sr_id');
        if (($ids = $this->siteIds()) !== null) {
            $q->whereIn('project_site_id', $ids);
        }

        return $q;
    }

    /** The latest requests for the dashboard, in the same scope as the list. */
    public function recentRequests(int $n = 5)
    {
        return $this->requests()->with('site:id,name')->orderByDesc('id')->take($n)->get();
    }

    public function openRequests(): int
    {
        return $this->requests()->whereNotIn('status', ['completed', 'cancelled'])->count();
    }

    public function completedRecently(): int
    {
        return $this->requests()->where('status', 'completed')->where('updated_at', '>=', now()->subDays(90))->count();
    }

    public function quotesWaiting(): int
    {
        $q = Quote::where('client_id', $this->user->client_id ?? 0)->where('status', 'sent');
        if (($ids = $this->siteIds()) !== null) {
            $q->whereHas('serviceRequest', fn ($r) => $r->whereIn('project_site_id', $ids));
        }

        return $q->count();
    }

    /** The oldest quote still waiting, for the dashboard card. */
    public function firstQuoteWaiting(): ?Quote
    {
        $q = Quote::where('client_id', $this->user->client_id ?? 0)->where('status', 'sent')->with('serviceRequest:id,sr_number,title');
        if (($ids = $this->siteIds()) !== null) {
            $q->whereHas('serviceRequest', fn ($r) => $r->whereIn('project_site_id', $ids));
        }

        return $q->orderBy('sent_at')->first();
    }

    public function nextVisit(): ?ServiceRequest
    {
        return $this->requests()->whereIn('status', ['approved', 'assigned'])->where('scheduled_eta_at', '>=', now())
            ->with('site:id,name')->orderBy('scheduled_eta_at')->first();
    }

    /** Client Admin only: active contracts with a call limit. */
    public function contractCalls(Tenant $tenant)
    {
        if ($this->user->role?->code !== 'client_admin' || ! $tenant->hasFeature('contracts')) {
            return collect();
        }

        return Contract::where('client_id', $this->user->client_id ?? 0)->whereIn('status', ['active', 'expiring_soon'])->whereNotNull('max_calls')->get();
    }
}
