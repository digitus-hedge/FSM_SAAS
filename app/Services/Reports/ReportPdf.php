<?php

namespace App\Services\Reports;

use App\Models\Tenant;
use App\Services\Notifications\EmailContent;
use App\Services\Pdf\DocumentData;
use App\Services\Pdf\IssuerDetails;
use App\Services\Pdf\PdfRenderer;

/**
 * Renders a report or the completion certificate to PDF. Since the PDF templates module (docs/specs/Pdf-Templates.md PDT-01) it uses the
 * same engine as the invoice and the quote: the company's template, the header, the footer text, "Page x of y" and the company watermark.
 * With the `brand_pdf` plan feature the template, logo and accent colour follow the company's choices; without it the neutral template
 * is used (company name in plain text, grey lines, no logo). The content of the report views does not change.
 */
class ReportPdf
{
    public function render(string $view, array $data, Tenant $tenant, string $title): string
    {
        $engine  = app(PdfRenderer::class);
        $setting = IssuerDetails::setting($tenant);
        $branded = $tenant->hasFeature('brand_pdf');
        $tpl     = $branded && in_array($setting->pdf_template, PdfRenderer::TEMPLATES, true) ? $setting->pdf_template : 'neutral';
        $brand   = EmailContent::brand($tenant);
        $live    = IssuerDetails::live($tenant);
        $label   = $live['tax_number_label'] ?: 'TRN';
        $generated = now($tenant->timezone ?: config('app.timezone'))->format('j M Y, H:i');

        $html = view($view, $data + [
            'i' => [
                'name' => $live['name'], 'legal_name' => $live['legal_name'], 'address' => DocumentData::lines($live['address']),
                'tax' => $live['tax_number'] ? $label . ' ' . $live['tax_number'] : null,
                'email' => $tenant->contact_email ?: null, 'phone' => $tenant->contact_phone ?: null,
                'logo' => $branded ? IssuerDetails::logoData($live['logo_path']) : null,
            ],
            'tpl' => $tpl, 'accent' => $branded ? $brand['accent'] : '#555555', 'ink' => $branded ? $brand['ink'] : '#FFFFFF',
            'title' => $title, 'generatedAt' => $generated,
            'company' => $live['name'], 'branded' => $branded, 'logo' => null,
        ])->render();

        return $engine->output($html, [
            'company' => $live['name'], 'title' => $title, 'number' => '', 'footer' => trim((string) $setting->pdf_footer_text),
            'generated' => $generated, 'mark' => $engine->watermark(null, $setting, $branded, $tenant),
        ]);
    }
}
