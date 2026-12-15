<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Services\Audit\AuditLogger;
use App\Services\Pdf\DocumentData;
use App\Services\Pdf\IssuerDetails;
use App\Services\Pdf\PdfRenderer;
use App\Services\Pdf\PdfResponse;
use App\Services\Pdf\PdfSample;
use App\Services\Permissions\PermissionLevel;
use Illuminate\Http\Request;

/**
 * Document templates (docs/specs/Pdf-Templates.md 5.1): look, invoice title, footer text, watermark. Company Admin only
 * (settings.manage at full). The logo is on Branding; legal name, address, tax number and bank details are in Company settings.
 */
class DocumentTemplatesController extends Controller
{
    private function tenant(): Tenant
    {
        $tenant = Tenant::current();
        abort_unless($tenant, 404);
        abort_unless(PermissionLevel::canChange(auth()->user(), 'settings.manage'), 403);

        return $tenant;
    }

    public function index()
    {
        $tenant = $this->tenant();

        return view('admin.document-templates.index', [
            'tenant'  => $tenant,
            'setting' => IssuerDetails::setting($tenant),
            'branded' => $tenant->hasFeature('brand_pdf'),
            'hasTaxNumber' => trim((string) IssuerDetails::setting($tenant)->tax_number) !== '',
        ]);
    }

    public function update(Request $request, AuditLogger $audit)
    {
        $tenant  = $this->tenant();
        $setting = IssuerDetails::setting($tenant);
        $branded = $tenant->hasFeature('brand_pdf');

        $data = $request->validate([
            'document_title'        => ['required', 'in:invoice,tax_invoice'],
            'pdf_footer_text'       => ['nullable', 'string', 'max:300'],
            'pdf_template'          => ['nullable', 'in:classic,modern,minimal'],
            'pdf_show_paid_watermark' => ['nullable', 'boolean'],
            'pdf_watermark_mode'    => ['nullable', 'in:none,text,logo'],
            'pdf_watermark_text'    => ['nullable', 'string', 'max:30'],
            'pdf_watermark_opacity' => ['nullable', 'integer', 'between:5,30'],
        ], [
            'pdf_watermark_text.max'    => 'The watermark text can be up to 30 characters.',
            'pdf_watermark_opacity.between' => 'The opacity must be between 5 and 30.',
            'pdf_watermark_opacity.integer' => 'The opacity must be between 5 and 30.',
        ]);

        if ($data['document_title'] === 'tax_invoice' && trim((string) $setting->tax_number) === '') {
            return back()->withErrors(['document_title' => 'Enter the company tax number before choosing Tax Invoice.'])->withInput();
        }

        $new = [
            'document_title'          => $data['document_title'],
            'pdf_footer_text'         => trim((string) ($data['pdf_footer_text'] ?? '')) ?: null,
            'pdf_show_paid_watermark' => (bool) ($data['pdf_show_paid_watermark'] ?? false),
        ];
        if ($branded) {   // the look and the company watermark are part of the plan (D18); on other plans the stored values stay
            $new += [
                'pdf_template'          => $data['pdf_template'] ?? $setting->pdf_template ?? 'classic',
                'pdf_watermark_mode'    => $data['pdf_watermark_mode'] ?? 'none',
                'pdf_watermark_text'    => trim((string) ($data['pdf_watermark_text'] ?? '')) ?: null,
                'pdf_watermark_opacity' => $data['pdf_watermark_opacity'] ?? 10,
            ];
        }

        $changed = array_keys(array_filter($new, fn ($v, $k) => $setting->{$k} != $v, ARRAY_FILTER_USE_BOTH));
        TenantSetting::updateOrCreate(['tenant_id' => $tenant->id], $new);

        if ($changed) {   // the key names only, never the footer text
            $audit->log('pdf_settings.updated', ['tenant_id' => $tenant->id, 'item_type' => 'tenant_settings', 'item_id' => $tenant->id, 'new' => ['changed' => $changed]]);
        }

        return back()->with('success', 'Document settings saved.');
    }

    /** D23: a sample invoice with the company's own choices. Sample data, nothing saved. */
    public function preview(Request $request)
    {
        $tenant  = $this->tenant();
        $setting = IssuerDetails::setting($tenant);
        $status  = in_array($request->query('status'), ['draft', 'paid', 'void'], true) ? $request->query('status') : 'sent';
        $inv     = PdfSample::invoice($tenant, $status);
        $data    = DocumentData::invoice($inv, $tenant, IssuerDetails::live($tenant), true);

        return PdfResponse::inline(app(PdfRenderer::class)->document($data, $tenant, $setting), 'preview');
    }
}
