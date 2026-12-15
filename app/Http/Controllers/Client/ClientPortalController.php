<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\{Attachment, Client, ProjectSite, ServiceCategory, ServiceRequest, Tenant};
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\{Quote, QuoteEvent, Invoice};

class ClientPortalController extends Controller
{
    /** Professional/Enterprise only — same gate as sign-in. */
    private function guardPlan(): Tenant
    {
        $tenant = Tenant::current();
        abort_unless($tenant, 404);
        $planCode = $tenant->plan?->code;
        abort_unless(in_array($planCode, ['professional', 'enterprise'], true), 403);
        return $tenant;
    }

    /** SRs this user is allowed to see at all. */
    private function scopedRequests()
    {
        $user = auth()->user();
        // the company is checked here too: the route binding runs before the company is known, so another company's request is a 404 on its own
        $query = ServiceRequest::where('tenant_id', $user->tenant_id)->where('client_id', $user->client_id ?? 0)->whereNull('parent_sr_id');   // a client sees one request, not its trades (D25)

        if ($user->role?->code === 'client_viewer') {
            $siteIds = $user->site_scope_json ?? [];
            $query->whereIn('project_site_id', $siteIds ?: [0]); // [0] = see nothing if unscoped
        }

        return $query;
    }

    /* ========== LIST ========== */

    public function requests(Request $request)
    {
        $this->guardPlan();
        $tab = $request->input('tab', 'open');

        $base = fn () => $this->scopedRequests()
            ->with(['site:id,name', 'category:id,name'])
            ->orderByDesc('id');

        $items = match ($tab) {
            'closed' => $base()->whereIn('status', ['completed', 'cancelled'])->paginate(25)->withQueryString(),
            'all'    => $base()->paginate(25)->withQueryString(),
            default  => $base()->whereNotIn('status', ['completed', 'cancelled'])->paginate(25)->withQueryString(),
        };

        return view('client.requests.index', compact('items', 'tab'));
    }

    /** RPT / D5: the completion certificate of the client's own completed request, as a PDF without a price. */
    public function certificate(ServiceRequest $serviceRequest)
    {
        $tenant = $this->guardPlan();
        abort_unless($tenant->hasFeature('reports_full'), 403);
        abort_unless($this->scopedRequests()->whereKey($serviceRequest->id)->exists(), 404);
        if ($serviceRequest->status !== 'completed') {
            throw new \App\Services\Forms\FormException('REPORT_NOT_COMPLETED', 'A completion certificate is only for a completed request.');
        }
        $pdf = app(\App\Services\Reports\ReportPdf::class)->render('reports.pdf.certificate', app(\App\Services\Reports\ReportData::class)->certificate($serviceRequest), $tenant, 'Completion certificate');

        return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="certificate-' . $serviceRequest->sr_number . '.pdf"']);
    }

    /** PMC / D3: upcoming maintenance at the client's own sites, read only. */
    public function maintenance()
    {
        $tenant = $this->guardPlan();
        abort_unless($tenant->hasFeature('pm_time'), 403);
        $user = auth()->user();
        $days = 90;
        $today = \Carbon\Carbon::parse(now($tenant->timezone ?: config('app.timezone'))->toDateString());

        $siteQuery = ProjectSite::where('client_id', $user->client_id ?? 0);
        if ($user->role?->code === 'client_viewer') {
            $siteQuery->whereIn('id', $user->site_scope_json ?: [0]);
        }
        $siteIds = $siteQuery->pluck('id');

        $visits = [];
        foreach (\App\Models\PmSchedule::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('status', 'active')
            ->whereIn('project_site_id', $siteIds)->with(['site:id,name', 'category:id,name', 'assetRows.asset:id,name'])->get() as $s) {
            $assets = $s->assetRows->map(fn ($r) => $r->asset?->name)->filter();
            foreach (\App\Services\Maintenance\Frequency::between($s->first_due_date, $s->frequency, $s->interval_value, \Carbon\Carbon::parse(max($today, $s->next_due_date)->toDateString()), $today->copy()->addDays($days)) as $d) {
                if ($s->end_date && $d->gt($s->end_date)) {
                    break;
                }
                $visits[] = ['date' => $d, 'what' => $assets->count() > 1 ? $assets->count() . ' assets' : ($assets->first() ?? 'Maintenance'),
                    'site' => $s->site?->name, 'category' => $s->category?->name];
            }
        }
        usort($visits, fn ($a, $b) => $a['date'] <=> $b['date']);

        return view('client.maintenance', ['visits' => $visits, 'days' => $days]);
    }

    public function show(ServiceRequest $serviceRequest)
    {
        $this->guardPlan();
        abort_unless(
            $this->scopedRequests()->whereKey($serviceRequest->id)->exists(),
            404
        );

        $serviceRequest->load(['site:id,name,address', 'category:id,name']);
        // D25: a client never sees the workshop's name, only their own site
        if ($serviceRequest->service_mode === 'depot' && $serviceRequest->home_site_id) {
            $serviceRequest->setRelation('site', ProjectSite::withoutGlobalScopes()->find($serviceRequest->home_site_id, ['id', 'name', 'address']));
        }

        // Client-safe field set only — never priority, coverage, internal notes,
        // expenses, GPS, hold/QC reasons or technician contact details.
        // D25: a client sees the checklist result and only the answers marked "visible to client".
        $checklistVersion = ($serviceRequest->checklist_result && $serviceRequest->form_template_version_id)
            ? \App\Models\FormTemplateVersion::withoutGlobalScopes()->find($serviceRequest->form_template_version_id) : null;

        // Only notes marked "visible in client portal". The author shows as a first name and the company name, never the full name.
        $companyName = \App\Models\Tenant::current()?->name;
        $sharedNotes = \App\Models\SrNote::where('tenant_id', $serviceRequest->tenant_id)
            ->where('service_request_id', $serviceRequest->id)
            ->where('visibility', 'client_visible')
            ->with('user:id,name')->orderByDesc('id')->get()
            ->map(fn ($n) => [
                'author' => $n->user ? (explode(' ', trim($n->user->name))[0] . ', ' . $companyName) : $companyName,
                'at'     => $n->created_at->format('d M Y, H:i'),
                'body'   => $n->body,
            ])->all();

        return view('client.requests.show', [
            'sharedNotes' => $sharedNotes, 'companyName' => $companyName,
            'checklistVersion' => $checklistVersion,
            'sr'       => $serviceRequest,
            'canEdit'  => $serviceRequest->status === 'pending'
                          && $serviceRequest->created_by_user_id === auth()->id(),
        ]);
    }

    /* ========== RAISE (Client Admin only) ========== */

    private function guardCanRaise(): void
    {
        abort_unless(auth()->user()?->role?->code === 'client_admin', 403);
    }

    public function raiseForm()
    {
        $this->guardPlan();
        $this->guardCanRaise();

        $user = auth()->user();
        $sites      = ProjectSite::where('client_id', $user->client_id)->orderBy('name')->get(['id', 'name']);
        $categories = ServiceCategory::active()->orderBy('name')->get(['id', 'name']);

        return view('client.requests.raise', compact('sites', 'categories'));
    }

    public function raiseStore(Request $request)
    {
        $tenant = $this->guardPlan();
        $this->guardCanRaise();

        $user = auth()->user();

        $data = $request->validate([
            'project_site_id'     => ['required', 'integer'],
            'service_category_id' => ['required', 'integer', 'exists:service_categories,id'],
            'description'         => ['required', 'string', 'min:3', 'max:2000'],
            'photos'               => ['nullable', 'array', 'max:10'],
            'photos.*'             => ['image', 'max:10240'],
        ], [
            'description.required' => 'Please describe the issue.',
            'photos.max'           => 'Up to 10 photos.',
        ]);

        // Site must actually belong to this client.
        $site = ProjectSite::where('client_id', $user->client_id)
            ->findOrFail($data['project_site_id']);

        $category = ServiceCategory::findOrFail($data['service_category_id']);

        // At most 30 requests a day for this client company.
        $todayCount = ServiceRequest::where('client_id', $user->client_id)
            ->whereDate('created_at', today())
            ->count();
        abort_if($todayCount >= 30, 422, "Daily request limit reached for {$tenant->name}. Please try again tomorrow or contact your account manager.");

        $sr = ServiceRequest::create([
            'tenant_id'            => $tenant->id,
            'sr_number'            => ServiceRequest::nextSrNumber($tenant->id),
            'client_id'            => $user->client_id,
            'project_site_id'      => $site->id,
            'service_category_id'  => $category->id,
            'source'               => 'client_portal',
            'priority'             => 'medium', // clients can never set priority
            'status'               => 'pending',
            'title'                => trim("{$category->name} — {$site->name}"),
            'description'          => $data['description'],
            'invoice_mandatory'    => (bool) ($category->invoice_mandatory ?? false),
            'proof_rules_snapshot' => [
                'require_before_photo' => (bool) ($category->require_before_photo ?? true),
                'require_after_photo'  => (bool) ($category->require_after_photo ?? true),
                'require_signature'    => (bool) ($category->require_signature ?? true),
                'require_checklist'    => (bool) ($category->require_checklist ?? false),
            ],
            'created_by_user_id'   => $user->id,
        ]);

        foreach ($request->file('photos', []) as $photo) {
            $path = $photo->store("sr/{$sr->id}/attachments", 'public');
            Attachment::create([
                'tenant_id'           => $tenant->id,
                'attachable_type'     => ServiceRequest::class,
                'attachable_id'       => $sr->id,
                'kind'                => 'sr_attachment',
                'storage_path'        => $path,
                'original_name'       => $photo->getClientOriginalName(),
                'mime_type'           => $photo->getMimeType(),
                'size_bytes'          => $photo->getSize(),
                'captured_at'         => now(),
                'uploaded_by_user_id' => $user->id,
                'client_event_uuid'   => (string) Str::uuid(),
            ]);
        }

        return redirect()->route('portal.requests.show', $sr)->with('success', 'Request raised — ' . $sr->sr_number);
    }

    /* ========== CANCEL / EDIT while Pending ========== */

    private function guardOwnPending(ServiceRequest $sr): void
    {
        abort_unless(
            $this->scopedRequests()->whereKey($sr->id)->exists()
            && $sr->status === 'pending'
            && $sr->created_by_user_id === auth()->id(),
            404
        );
    }

    public function cancel(ServiceRequest $serviceRequest)
    {
        $this->guardPlan();
        $this->guardCanRaise();
        $this->guardOwnPending($serviceRequest);

        $serviceRequest->update([
            'status'              => 'cancelled',
            'cancellation_reason' => 'Cancelled by client.',
        ]);

        return redirect()->route('portal.requests.index')->with('success', 'Request cancelled.');
    }

    public function update(Request $request, ServiceRequest $serviceRequest)
    {
        $this->guardPlan();
        $this->guardCanRaise();
        $this->guardOwnPending($serviceRequest);

        $data = $request->validate([
            'description' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $serviceRequest->update(['description' => $data['description']]);

        return redirect()->route('portal.requests.show', $serviceRequest)->with('success', 'Updated.');
    }

    /* ========== QUOTES ========== */

private function scopedQuotes()
{
    $user = auth()->user();
    $query = Quote::where('client_id', $user->client_id ?? 0)
        ->whereIn('status', ['sent', 'accepted', 'rejected']); // never expose drafts

    if ($user->role?->code === 'client_viewer') {
        $siteIds = $user->site_scope_json ?? [];
        $query->whereHas('serviceRequest', fn ($q) => $q->whereIn('project_site_id', $siteIds ?: [0]));
    }

    return $query;
}

public function quotes(Request $request)
{
    $this->guardPlan();
    $items = $this->scopedQuotes()
        ->with(['serviceRequest:id,sr_number,title'])
        ->orderByDesc('sent_at')
        ->paginate(25);

    return view('client.quotes.index', compact('items'));
}

public function quoteShow(Quote $quote)
{
    $this->guardPlan();
    abort_unless($this->scopedQuotes()->whereKey($quote->id)->exists(), 404);

    $quote->load(['items.taxRate', 'serviceRequest', 'pdfAttachment']);

    return view('client.quotes.show', compact('quote'));
}

public function quoteAccept(Quote $quote)
{
    $this->guardPlan();
    $this->guardCanRaise(); // only Client Admin answers quotes
    abort_unless($this->scopedQuotes()->whereKey($quote->id)->exists(), 404);
    abort_unless($quote->status === 'sent', 422, 'This quote can no longer be accepted.');

    $user = auth()->user();

    $quote->update([
        'status'            => 'accepted',
        'responded_at'      => now(),
        'responded_by_name' => $user->name,
        'responded_ip'      => request()->ip(),
    ]);
    $quote->serviceRequest->update(['status' => 'approved']);
    app(\App\Services\Sla\SlaClock::class)->startOnApproval($quote->serviceRequest->fresh());   // blueprint 7.1: acceptance starts the clock

    QuoteEvent::create([
        'tenant_id'   => $quote->tenant_id,
        'quote_id'    => $quote->id,
        'user_id'     => $user->id,
        'type'        => 'accepted',
        'label'       => "Accepted by {$user->name} (client portal)",
        'occurred_at' => now(),
    ]);

    return redirect()->route('portal.quotes.show', $quote)->with('success', 'Quote accepted.');
}

public function quoteReject(Request $request, Quote $quote)
{
    $this->guardPlan();
    $this->guardCanRaise();
    abort_unless($this->scopedQuotes()->whereKey($quote->id)->exists(), 404);
    abort_unless($quote->status === 'sent', 422, 'This quote can no longer be rejected.');

    $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
    $user = auth()->user();

    $quote->update([
        'status'            => 'rejected',
        'responded_at'      => now(),
        'responded_by_name' => $user->name,
        'responded_ip'      => $request->ip(),
        'rejection_reason'  => $data['reason'] ?? null,
    ]);

    // Blueprint 7.1: Quoted -> Cancelled when the client rejects. Reason recorded.
    $sr = $quote->serviceRequest;
    if ($sr && $sr->status === 'quoted') {
        $fromStatus = $sr->status;
        $reason = 'Quote rejected by client'
            . (! empty($data['reason']) ? ': ' . $data['reason'] : '.');

        $sr->update([
            'status'              => 'cancelled',
            'cancellation_reason' => $reason,
        ]);

        \App\Models\SrStatusHistory::log($sr, $fromStatus, 'cancelled', 'user', $user->id, $reason);
    }

    QuoteEvent::create([
        'tenant_id'   => $quote->tenant_id,
        'quote_id'    => $quote->id,
        'user_id'     => $user->id,
        'type'        => 'rejected',
        'label'       => "Rejected by {$user->name} (client portal)",
        'occurred_at' => now(),
    ]);

    return redirect()->route('portal.quotes.show', $quote)->with('success', 'Quote rejected.');
}
/* ========== INVOICES (read-only, no payment) ========== */

private function scopedInvoices()
{
    $user = auth()->user();
    // Spec: "The client sees sent invoices only" — never draft/pending_approval/approved.
    $query = Invoice::where('client_id', $user->client_id ?? 0)
        ->whereNotIn('status', ['draft', 'pending_approval', 'approved']);

    if ($user->role?->code === 'client_viewer') {
        $siteIds = $user->site_scope_json ?? [];
        $query->whereHas('serviceRequest', fn ($q) => $q->whereIn('project_site_id', $siteIds ?: [0]));
    }

    return $query;
}

public function invoices(Request $request)
{
    $this->guardPlan();
    $items = $this->scopedInvoices()
        ->with(['serviceRequest:id,sr_number,title'])
        ->orderByDesc('sent_at')
        ->paginate(25);

    return view('client.invoices.index', compact('items'));
}

public function invoiceShow(Invoice $invoice)
{
    $this->guardPlan();
    abort_unless($this->scopedInvoices()->whereKey($invoice->id)->exists(), 404);

    $invoice->load(['items.taxRate', 'serviceRequest', 'pdfAttachment']);

    return view('client.invoices.show', compact('invoice'));
}

public function invoicePdf(Invoice $invoice)
{
    $this->guardPlan();
    abort_unless($this->scopedInvoices()->whereKey($invoice->id)->exists(), 404);

    return \App\Services\Pdf\PdfResponse::inline(app(\App\Services\Pdf\PdfRenderer::class)->invoice($invoice), $invoice->invoice_number);
}
}