<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Quote;
use App\Models\Tenant;
use App\Models\TenantSetting;
use Illuminate\Http\Request;

class CompanySettingsController extends Controller
{
    private function guard(): void
    {
        abort_unless(\App\Services\Permissions\PermissionLevel::canChange(auth()->user(), 'settings.manage'), 403);
    }

    /**
     * The base currency locks once the company has SENT a quote or an invoice (owner's go-live rule; drafts do not lock it).
     * sent_at is the sending mark; the status list also catches older rows sent before sent_at was written.
     */
    private function currencyLocked(\App\Models\Tenant $tenant): bool
    {
        return Quote::where('tenant_id', $tenant->id)
                ->where(fn ($q) => $q->whereNotNull('sent_at')->orWhereIn('status', ['sent', 'accepted', 'rejected', 'expired', 'superseded']))
                ->exists()
            || Invoice::where('tenant_id', $tenant->id)
                ->where(fn ($q) => $q->whereNotNull('sent_at')->orWhereIn('status', ['sent', 'partially_paid', 'paid', 'overdue', 'written_off']))
                ->exists();
    }

    private function viewGuard(): void
    {
        abort_unless(\App\Services\Permissions\PermissionLevel::canView(auth()->user(), 'settings.manage'), 403);
    }

    public function index()
    {
        $this->viewGuard();

        $tenant = Tenant::current();
        abort_unless($tenant, 404);

        $setting = $tenant->setting ?? new TenantSetting(['tenant_id' => $tenant->id]);

        $currencyLocked = $this->currencyLocked($tenant);

        return view('admin.company-settings.index', [
            'tenant'         => $tenant,
            'setting'        => $setting,
            'currencyLocked' => $currencyLocked,
        ]);
    }

    public function update(Request $request)
    {
        $this->guard();

        $tenant = Tenant::current();
        abort_unless($tenant, 404);

        $currencyLocked = $this->currencyLocked($tenant);

        $data =$request->validate([
            'base_currency'             => [$currencyLocked ? 'nullable' : 'required', 'string', 'size:3'],
            'reopen_window_days'        => ['required', 'integer', 'min:0', 'max:365'],
            'feedback_link_days'        => ['nullable', 'integer', 'min:1', 'max:90'],
            'client_sign_in_link_hours' => ['nullable', 'integer', 'min:1', 'max:168'],
            'require_two_factor'        => ['nullable', 'boolean'],
            'legal_name'                => ['nullable', 'string', 'max:190'],
            'company_address'           => ['nullable', 'string', 'max:1000'],
            'tax_number'                => ['nullable', 'string', 'max:60'],
            'tax_number_label'          => ['nullable', 'string', 'max:20'],
            'bank_details'              => ['nullable', 'string', 'max:1000'],
        ], [
            'base_currency.required'      => 'Choose your company currency.',
            'reopen_window_days.required' => 'Set the reopen window (0 = never allow reopening).',
        ]);

        // Spec D5: the tax number stays while the invoice title is Tax Invoice.
        $existing = TenantSetting::where('tenant_id', $tenant->id)->first();
        if ($existing && $existing->document_title === 'tax_invoice' && trim((string) ($data['tax_number'] ?? '')) === '') {
            return back()->withErrors(['tax_number' => 'The tax number is needed while the invoice title is Tax Invoice.'])->withInput();
        }

        $details = [
            'legal_name'       => trim((string) ($data['legal_name'] ?? '')) ?: null,
            'company_address'  => trim((string) ($data['company_address'] ?? '')) ?: null,
            'tax_number'       => trim((string) ($data['tax_number'] ?? '')) ?: null,
            'tax_number_label' => trim((string) ($data['tax_number_label'] ?? '')) ?: 'TRN',
            'bank_details'     => trim((string) ($data['bank_details'] ?? '')) ?: null,
        ];
        $changedDetails = array_keys(array_filter($details, fn ($v, $k) => ($existing?->{$k}) != $v, ARRAY_FILTER_USE_BOTH));

        if (! $currencyLocked && ! empty($data['base_currency'])) {
            $tenant->update(['base_currency' => strtoupper($data['base_currency'])]);
        }

        TenantSetting::updateOrCreate(
            ['tenant_id' => $tenant->id],
            [
                'reopen_window_days'        => $data['reopen_window_days'],
                'feedback_link_days'        => $data['feedback_link_days'] ?? 14,
                'client_sign_in_link_hours' => $data['client_sign_in_link_hours'] ?? 72,
                'require_two_factor'        => (bool) ($data['require_two_factor'] ?? false),
            ] + $details
        );

        if ($changedDetails) {   // the key names only, never the bank text
            app(\App\Services\Audit\AuditLogger::class)->log('company_details.updated', ['tenant_id' => $tenant->id, 'item_type' => 'tenant_settings', 'item_id' => $tenant->id, 'new' => ['changed' => $changedDetails]]);
        }

        return back()->with('success', 'Company settings saved.');
    }
}