<?php

namespace Tests\Feature\Pdf;

use App\Services\Reports\ReportPdf;
use PHPUnit\Framework\Attributes\Test;

/** PDT-036: the reports and the completion certificate use the same engine: header, footer text, page numbers and the company watermark. */
class PdfReportsTest extends PdfTestCase
{
    private function table(array $rows, $tenant): string
    {
        return $this->pdfText(app(ReportPdf::class)->render('reports.pdf.table', ['headings' => ['Name', 'Count'], 'rows' => $rows, 'month' => '2026-11', 'monthToDate' => false], $tenant, 'SLA report'));
    }

    #[Test]
    public function pdt_036_a_report_has_the_company_header_footer_page_numbers_and_the_company_watermark(): void
    {
        $t = $this->makeTenant(slug: 'rpt');
        $this->details($t, ['pdf_watermark_mode' => 'text', 'pdf_watermark_text' => 'CONFIDENTIAL']);
        $text = $this->table([['Alpha', 3], ['Beta', 5]], $t->fresh());

        foreach (['RPT Ltd', 'Acme Trading LLC', 'TRN 100200300400', 'SLA report', '2026-11', 'Alpha', 'Beta', 'Reg no 555 www.acme.test', 'Page 1 of 1', 'Generated', 'CONFIDENTIAL'] as $x) {
            $this->assertStringContainsString($x, $text, "missing: {$x}");
        }
    }

    #[Test]
    public function pdt_036b_a_plan_without_brand_pdf_gets_the_neutral_look_and_no_company_watermark(): void
    {
        $t = $this->makeTenant($this->starterPlan(), slug: 'rpt2');
        $this->details($t, ['pdf_watermark_mode' => 'text', 'pdf_watermark_text' => 'CONFIDENTIAL']);
        $text = $this->table([['Alpha', 3]], $t->fresh());

        $this->assertStringContainsString('RPT2 Ltd', $text);
        $this->assertStringContainsString('Reg no 555', $text);
        $this->assertStringContainsString('Page 1 of 1', $text);
        $this->assertStringNotContainsString('CONFIDENTIAL', $text);
    }

    #[Test]
    public function pdt_036c_a_long_report_repeats_the_table_heading_and_the_footer_on_every_page(): void
    {
        $t = $this->makeTenant(slug: 'rpt3');
        $this->details($t);
        $rows = array_map(fn ($i) => ["Row number {$i}", $i], range(1, 120));
        $bytes = app(ReportPdf::class)->render('reports.pdf.table', ['headings' => ['Name', 'Count'], 'rows' => $rows, 'month' => '2026-11', 'monthToDate' => false], $t->fresh(), 'SLA report');
        $pages = (new \Smalot\PdfParser\Parser())->parseContent($bytes)->getPages();

        $this->assertGreaterThan(1, count($pages));
        foreach ($pages as $i => $page) {
            $text = preg_replace('/\s+/', ' ', $page->getText());
            $this->assertStringContainsString('Page ' . ($i + 1) . ' of ' . count($pages), $text);
            $this->assertStringContainsString('Reg no 555', $text);
            if ($i > 0) {
                $this->assertStringContainsString('Name Count', $text);
            }
        }
    }

    #[Test]
    public function pdt_036d_the_certificate_keeps_its_fields_and_has_the_company_header_and_footer(): void
    {
        $t = $this->makeTenant(slug: 'rpt4');
        $this->details($t);
        $client = $this->makeClient($t, 'Globex Client');
        $sr = $this->makeServiceRequest($t, $client, 'completed');
        $sr->forceFill(['title' => 'Boiler service', 'completed_at' => '2026-11-05 08:00:00', 'customer_signer_name' => 'Mr Khan', 'customer_signature_attachment_id' => 1])->save();

        $bytes = app(ReportPdf::class)->render('reports.pdf.certificate', app(\App\Services\Reports\ReportData::class)->certificate($sr->fresh()), $t->fresh(), 'Completion certificate');
        $text = $this->pdfText($bytes);

        foreach (['RPT4 Ltd', 'Acme Trading LLC', 'Completion certificate', 'Request', 'Globex Client', 'Boiler service', '5 Nov 2026', 'Signed by Mr Khan', 'Reg no 555', 'Page 1 of 1'] as $x) {
            $this->assertStringContainsString($x, $text, "missing: {$x}");
        }
        $this->assertStringNotContainsStringIgnoringCase('price', $text);
    }
}
