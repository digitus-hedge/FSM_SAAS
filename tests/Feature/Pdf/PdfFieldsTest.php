<?php

namespace Tests\Feature\Pdf;

use App\Models\InvoiceItem;
use App\Services\Pdf\PdfRenderer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/** PDT-001 to PDT-019: every field of the invoice and quote (spec section 7) is in the PDF, plus templates, watermarks and the title rule. */
class PdfFieldsTest extends PdfTestCase
{
    private $t;

    protected function setUp(): void
    {
        parent::setUp();
        $this->t = $this->makeTenant(slug: 'pdfco');
        $this->details($this->t);
    }

    private function invoiceText($inv): string
    {
        return $this->pdfText(app(PdfRenderer::class)->invoice($inv));
    }

    #[Test]
    public function pdt_001_an_invoice_with_every_field_filled_shows_every_field(): void
    {
        $text = $this->invoiceText($this->fullInvoice($this->t));

        foreach ([
            'PDFCO Ltd', 'Acme Trading LLC', 'Office 12, Example Tower', 'Sample City', 'TRN 100200300400',          // issuer
            'Invoice', 'INV-2026-000012', 'Issued 1 Dec 2026', 'Due 15 Dec 2026', 'Legal # LEG-7788', 'Request SR-T-',  // title and meta
            'Globex Client', '9 Customer Road', 'Client City', 'TRN CUST-998877', 'Harbour Office, Dubai',               // customer, site
            'Compressor repair', 'Gas refill', '300.00', '600.00', '5%',                                                 // lines
            '27.00', '18.00',                                                                                            // VAT per line, on each line after its share of the discount
            'Subtotal AED 1,000.00', 'Discount -AED 100.00', 'Tax AED 45.00', 'Total AED 945.00', 'Paid AED 600.00', 'Balance due AED 345.00',
            'Payment information', 'Bank: Example Bank', 'IBAN: AE00 1111 2222', 'Reference: INV-2026-000012',         // payment block
            'Notes', 'Pay within 14 days.', 'Thank you.',
            'Customer copy. The legal tax invoice is issued separately where the law requires it.',
            'Reg no 555 www.acme.test', 'Page 1 of', 'Generated',
        ] as $expected) {
            $this->assertStringContainsString($expected, $text, "missing: {$expected}");
        }
    }

    #[Test]
    public function pdt_002_a_quote_with_every_field_filled_shows_every_field(): void
    {
        $text = $this->pdfText(app(PdfRenderer::class)->quote($this->fullQuote($this->t)));

        foreach ([
            'PDFCO Ltd', 'Acme Trading LLC', 'TRN 100200300400', 'Quote', 'QT-2026-000007', 'Valid until 31 Dec 2026', 'Request SR-T-',
            'Globex Client', 'TRN CUST-998877', 'Harbour Office, Dubai', 'Compressor repair', 'pcs', 'job', 'VAT 5%', '27.00', '18.00',
            'Subtotal AED 1,000.00', 'Discount -AED 100.00', 'Tax AED 45.00', 'Total AED 945.00', 'Terms', 'Valid for 14 days.', 'Payment on completion.', 'Page 1 of 1',
        ] as $expected) {
            $this->assertStringContainsString($expected, $text, "missing: {$expected}");
        }
        $this->assertStringNotContainsString('Customer copy', $text);
        $this->assertStringNotContainsString('Payment information', $text);
    }

    #[Test]
    public function pdt_003_nothing_optional_filled_prints_no_empty_labels(): void
    {
        $t = $this->makeTenant(slug: 'bare');
        $inv = $this->makeInvoice($t, $this->makeClient($t, 'Plain Client'), ['invoice_number' => 'INV-BARE-1', 'status' => 'sent', 'subtotal' => 100, 'total' => 100, 'balance' => 100, 'service_request_id' => 99999]);
        InvoiceItem::create(['invoice_id' => $inv->id, 'line_no' => 1, 'description' => 'Work', 'quantity' => 1, 'unit_rate' => 100, 'line_total' => 100]);
        $text = $this->invoiceText($inv);

        $this->assertStringContainsString('Request —', $text);
        $this->assertStringNotContainsString('Legal #', $text);
        $this->assertStringNotContainsString('TRN', $text);
        $this->assertStringContainsString('Please reference INV-BARE-1 on your payment. Bank details are available on request.', $text);
    }

    #[Test]
    public function pdt_004_an_old_tax_id_that_is_an_address_is_not_printed(): void
    {
        $inv = $this->fullInvoice($this->t);
        $inv->client->forceFill(['tax_id' => '12 Main Street, Dubai'])->save();

        $this->assertStringNotContainsString('Main Street', $this->invoiceText($inv->fresh()));
    }

    #[Test]
    public function pdt_005_the_payment_block_and_watermarks_follow_the_status(): void
    {
        foreach (['paid' => [0, 'PAID', false], 'void' => [345, 'VOID', false], 'written_off' => [0, null, false], 'draft' => [345, 'DRAFT', false], 'overdue' => [345, null, true]] as $status => [$bal, $mark, $pay]) {
            $inv  = $this->fullInvoice($this->t, null, ['status' => $status, 'balance' => $bal]);
            $text = $this->invoiceText($inv);
            $this->assertSame($pay, str_contains($text, 'Payment information'), "payment block for {$status}");
            foreach (['PAID', 'VOID', 'DRAFT'] as $w) {
                $this->assertSame($mark === $w, str_contains($text, $w), "{$w} on {$status}");
            }
        }
        foreach (['pending_approval', 'approved'] as $status) {
            $this->assertStringContainsString('DRAFT', $this->invoiceText($this->fullInvoice($this->t, null, ['status' => $status])));
        }
    }

    #[Test]
    public function pdt_006_the_base_currency_lines_show_on_the_office_copy_and_on_a_client_tax_invoice_only(): void
    {
        $fx = ['currency_code' => 'USD', 'exchange_rate' => '3.6725', 'base_total' => 3470.51];
        $inv = $this->fullInvoice($this->t, null, $fx);
        $r = app(PdfRenderer::class);

        $office = $this->pdfText($r->invoice($inv, true));
        $this->assertStringContainsString('Tax in AED AED 165.26', $office);       // 45 x 3.6725 = 165.2625
        $this->assertStringContainsString('Total in AED AED 3,470.51', $office);
        $this->assertStringContainsString('1 USD = 3.6725 AED', $office);

        // a client copy titled "Invoice" hides the rate and the base amounts (the currency spec)
        $client = $this->pdfText($r->invoice($inv));
        $this->assertStringNotContainsString('Total in', $client);
        $this->assertStringNotContainsString('3.6725', $client);

        $this->details($this->t, ['document_title' => 'tax_invoice']);   // a client copy titled "Tax Invoice" shows them
        $taxInv = $this->pdfText($r->invoice($this->fullInvoice($this->t, null, $fx)));
        $this->assertStringContainsString('Tax Invoice', $taxInv);
        $this->assertStringContainsString('Total in AED AED 3,470.51', $taxInv);
        $this->assertStringContainsString('1 USD = 3.6725 AED', $taxInv);

        $q = $this->fullQuote($this->t, null, $fx);    // a quote: office yes, client never
        $this->assertStringContainsString('Total in AED', $this->pdfText($r->quote($q, true)));
        $this->assertStringNotContainsString('Total in', $this->pdfText($r->quote($q)));

        $this->assertStringNotContainsString('Total in', $this->pdfText($r->invoice($this->fullInvoice($this->t), true)));   // base currency document: none
    }

    #[Test]
    public function pdt_006b_a_15_line_invoice_fits_on_one_page_in_every_template(): void
    {
        foreach (['classic', 'modern', 'minimal'] as $tpl) {
            $this->details($this->t, ['pdf_template' => $tpl]);
            $inv = $this->fullInvoice($this->t, null, ['currency_code' => 'USD', 'exchange_rate' => '3.6725', 'base_total' => 3470.51]);
            for ($i = 3; $i <= 15; $i++) {
                \App\Models\InvoiceItem::create(['invoice_id' => $inv->id, 'line_no' => $i, 'description' => "Extra work item {$i}", 'quantity' => 1, 'unit_rate' => 1, 'line_total' => 1]);
            }
            $this->assertSame(1, $this->pdfPages(app(PdfRenderer::class)->invoice($inv->fresh(), true)), "{$tpl}: 15 lines, payment box, notes, base lines");
        }
    }

    #[Test]
    public function pdt_007_the_vat_column_is_left_out_when_the_lines_do_not_add_up(): void
    {
        $inv = $this->fullInvoice($this->t, null, ['tax_total' => 99]);   // an older document: its lines no longer give its Tax total

        $text = $this->invoiceText($inv);
        $this->assertStringNotContainsString('VAT', $text);
        $this->assertStringContainsString('Tax AED 99.00', $text);
    }

    #[Test]
    public function pdt_008_html_in_notes_and_descriptions_is_printed_as_text(): void
    {
        $inv = $this->fullInvoice($this->t, null, ['notes' => '<script>alert(1)</script> & <b>bold</b>']);
        InvoiceItem::where('invoice_id', $inv->id)->where('line_no', 1)->update(['description' => '<img src=x onerror=alert(1)>']);

        $text = $this->invoiceText($inv->fresh());
        $this->assertStringContainsString('<script>alert(1)</script> & <b>bold</b>', $text);
        $this->assertStringContainsString('<img src=x onerror=alert(1)>', $text);
    }

    #[Test]
    public function pdt_009_the_title_and_the_customer_copy_line_follow_the_setting(): void
    {
        $this->assertStringContainsString('Customer copy. The legal', $this->invoiceText($this->fullInvoice($this->t)));

        $this->details($this->t, ['document_title' => 'tax_invoice']);
        $text = $this->invoiceText($this->fullInvoice($this->t));
        $this->assertStringContainsString('Tax Invoice', $text);
        $this->assertStringNotContainsString('Customer copy', $text);

        $this->assertStringContainsString('Quote', $this->pdfText(app(PdfRenderer::class)->quote($this->fullQuote($this->t))));   // a quote never says Tax Invoice
        $this->assertStringNotContainsString('Tax Invoice', $this->pdfText(app(PdfRenderer::class)->quote($this->fullQuote($this->t))));
    }

    #[Test]
    #[DataProvider('templates')]
    public function pdt_010_each_template_returns_a_pdf(string $tpl): void
    {
        $this->details($this->t, ['pdf_template' => $tpl]);

        $this->assertStringContainsString('INV-2026-000012', $this->invoiceText($this->fullInvoice($this->t)));
    }

    public static function templates(): array
    {
        return ['classic' => ['classic'], 'modern' => ['modern'], 'minimal' => ['minimal']];
    }

    #[Test]
    public function pdt_011_a_long_invoice_has_the_header_and_footer_on_every_page(): void
    {
        $inv = $this->fullInvoice($this->t);
        for ($i = 3; $i <= 70; $i++) {
            InvoiceItem::create(['invoice_id' => $inv->id, 'line_no' => $i, 'description' => "Extra work item {$i}", 'quantity' => 1, 'unit_rate' => 1, 'line_total' => 1]);
        }
        $bytes = app(PdfRenderer::class)->invoice($inv->fresh());
        $pages = (new \Smalot\PdfParser\Parser())->parseContent($bytes)->getPages();

        $this->assertGreaterThan(1, count($pages));
        foreach ($pages as $i => $page) {
            $text = preg_replace('/\s+/', ' ', $page->getText());
            $this->assertStringContainsString('Page ' . ($i + 1) . ' of ' . count($pages), $text);
            $this->assertStringContainsString('Reg no 555', $text);
            if ($i > 0) {
                $this->assertStringContainsString('INV-2026-000012', $text);   // the short header after page one
                if (str_contains($text, 'Extra work item')) {
                    $this->assertStringContainsString('Description', $text);   // the table heading repeats on a page that has rows
                }
            }
        }
    }

    #[Test]
    public function pdt_012_a_plan_without_brand_pdf_gets_the_neutral_template_but_keeps_the_issuer_footer_and_status_marks(): void
    {
        $t = $this->makeTenant($this->starterPlan(), slug: 'starter');
        $this->details($t, ['pdf_template' => 'modern', 'pdf_watermark_mode' => 'text', 'pdf_watermark_text' => 'CONFIDENTIAL']);
        $t->forceFill(['logo_path' => 'branding/none.png'])->save();
        $text = $this->invoiceText($this->fullInvoice($t->fresh(), null, ['status' => 'draft']));

        $this->assertStringContainsString('Acme Trading LLC', $text);
        $this->assertStringContainsString('Reg no 555', $text);
        $this->assertStringContainsString('Page 1 of 1', $text);
        $this->assertStringContainsString('DRAFT', $text);
        $this->assertStringNotContainsString('CONFIDENTIAL', $text);
    }

    #[Test]
    public function pdt_013_014_the_paid_mark_has_a_switch_and_needs_a_zero_balance(): void
    {
        $this->assertStringContainsString('PAID', $this->invoiceText($this->fullInvoice($this->t, null, ['status' => 'paid', 'balance' => 0])));

        $this->details($this->t, ['pdf_show_paid_watermark' => false]);
        $this->assertStringNotContainsString('PAID', $this->invoiceText($this->fullInvoice($this->t, null, ['status' => 'paid', 'balance' => 0])));
        $this->assertStringContainsString('DRAFT', $this->invoiceText($this->fullInvoice($this->t, null, ['status' => 'draft'])));
        $this->assertStringContainsString('VOID', $this->invoiceText($this->fullInvoice($this->t, null, ['status' => 'void'])));

        $this->details($this->t, ['pdf_show_paid_watermark' => true]);
        $this->assertStringNotContainsString('PAID', $this->invoiceText($this->fullInvoice($this->t)));   // part paid
    }

    #[Test]
    public function pdt_015_the_company_watermark_shows_on_a_sent_invoice_and_yields_to_a_status_mark(): void
    {
        $this->details($this->t, ['pdf_watermark_mode' => 'text', 'pdf_watermark_text' => 'CONFIDENTIAL', 'pdf_watermark_opacity' => 12]);

        $this->assertStringContainsString('CONFIDENTIAL', $this->invoiceText($this->fullInvoice($this->t)));
        $draft = $this->invoiceText($this->fullInvoice($this->t, null, ['status' => 'draft']));
        $this->assertStringContainsString('DRAFT', $draft);
        $this->assertStringNotContainsString('CONFIDENTIAL', $draft);
    }
}
