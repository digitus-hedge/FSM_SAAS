<?php

namespace Tests\Feature\Pdf;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\ProjectSite;
use App\Models\Quote;
use App\Models\QuoteItem;
use App\Models\ServiceRequest;
use App\Models\TaxRate;
use App\Models\Tenant;
use App\Models\TenantSetting;
use Smalot\PdfParser\Parser;
use Tests\Feature\Currency\BillingTestCase;

/** Shared set-up for the PDF tests (docs/specs/Pdf-Templates.md section 10). */
abstract class PdfTestCase extends BillingTestCase
{
    protected function pdfText(string $bytes): string
    {
        $this->assertStringStartsWith('%PDF', $bytes);

        return trim(preg_replace('/\s+/', ' ', (new Parser())->parseContent($bytes)->getText()));
    }

    protected function pdfPages(string $bytes): int
    {
        return count((new Parser())->parseContent($bytes)->getPages());
    }

    protected function details(Tenant $t, array $extra = []): TenantSetting
    {
        return TenantSetting::updateOrCreate(['tenant_id' => $t->id], $extra + [
            'legal_name' => 'Acme Trading LLC', 'company_address' => "Office 12, Example Tower\nSample City", 'tax_number' => '100200300400',
            'tax_number_label' => 'TRN', 'bank_details' => "Bank: Example Bank\nIBAN: AE00 1111 2222", 'pdf_footer_text' => 'Reg no 555 www.acme.test',
        ]);
    }

    /** The wanted number when this company has none yet with it, else a different one (the number is unique for each company). */
    protected function freeNumber(string $model, string $col, Tenant $t, string $wanted): string
    {
        return $model::withoutGlobalScopes()->where('tenant_id', $t->id)->where($col, $wanted)->exists() ? $wanted . '-' . uniqid() : $wanted;
    }

    protected function clientWithDetails(Tenant $t, string $name = 'Globex Client'): Client
    {
        $c = $this->makeClient($t, $name);
        $c->forceFill(['billing_address' => "9 Customer Road\nClient City", 'tax_id' => 'CUST-998877'])->save();

        return $c;
    }

    /** An invoice with every field filled: a site, tax, a discount, a part payment, notes and a legal number. */
    protected function fullInvoice(Tenant $t, ?Client $client = null, array $attrs = []): Invoice
    {
        $client ??= $this->clientWithDetails($t);
        $site = ProjectSite::withoutGlobalScopes()->create(['tenant_id' => $t->id, 'client_id' => $client->id, 'site_code' => 'S' . uniqid(), 'name' => 'Harbour Office', 'city' => 'Dubai']);
        $sr = $this->makeServiceRequest($t, $client);
        $sr->forceFill(['project_site_id' => $site->id])->save();
        $rate = TaxRate::create(['tenant_id' => $t->id, 'name' => 'VAT', 'rate_percent' => 5, 'is_default' => false, 'is_active' => true]);

        $inv = $this->makeInvoice($t, $client, $attrs + [
            'service_request_id' => $sr->id, 'invoice_number' => $this->freeNumber(Invoice::class, 'invoice_number', $t, 'INV-2026-000012'), 'status' => 'partially_paid',
            'subtotal' => 1000, 'discount_total' => 100, 'tax_total' => 45, 'total' => 945, 'balance' => 345, 'base_total' => 945,
            'legal_invoice_number' => 'LEG-7788', 'notes' => "Pay within 14 days.\nThank you.", 'issued_at' => '2026-12-01 10:00:00', 'due_date' => '2026-12-15',
        ]);
        InvoiceItem::create(['invoice_id' => $inv->id, 'line_no' => 1, 'description' => 'Compressor repair', 'quantity' => 2, 'unit_rate' => 300, 'tax_rate_id' => $rate->id, 'line_total' => 600]);
        InvoiceItem::create(['invoice_id' => $inv->id, 'line_no' => 2, 'description' => 'Gas refill', 'quantity' => 1, 'unit_rate' => 400, 'tax_rate_id' => $rate->id, 'line_total' => 400]);

        return $inv->fresh();
    }

    protected function fullQuote(Tenant $t, ?Client $client = null, array $attrs = []): Quote
    {
        $client ??= $this->clientWithDetails($t);
        $site = ProjectSite::withoutGlobalScopes()->create(['tenant_id' => $t->id, 'client_id' => $client->id, 'site_code' => 'Q' . uniqid(), 'name' => 'Harbour Office', 'city' => 'Dubai']);
        $sr = $this->makeServiceRequest($t, $client, 'pending');
        $sr->forceFill(['project_site_id' => $site->id])->save();
        $rate = TaxRate::create(['tenant_id' => $t->id, 'name' => 'VAT', 'rate_percent' => 5, 'is_default' => false, 'is_active' => true]);

        $q = $this->makeQuote($t, $client, $sr, $attrs + [
            'quote_number' => $this->freeNumber(Quote::class, 'quote_number', $t, 'QT-2026-000007'), 'subtotal' => 1000, 'discount_total' => 100, 'tax_total' => 45, 'total' => 945, 'base_total' => 945,
            'terms' => "Valid for 14 days.\nPayment on completion.", 'valid_until' => '2026-12-31',
        ]);
        QuoteItem::where('quote_id', $q->id)->delete();
        QuoteItem::create(['quote_id' => $q->id, 'line_no' => 1, 'description' => 'Compressor repair', 'quantity' => 2, 'unit' => 'pcs', 'unit_rate' => 300, 'tax_rate_id' => $rate->id, 'line_total' => 600]);
        QuoteItem::create(['quote_id' => $q->id, 'line_no' => 2, 'description' => 'Gas refill', 'quantity' => 1, 'unit' => 'job', 'unit_rate' => 400, 'tax_rate_id' => $rate->id, 'line_total' => 400]);

        return $q->fresh();
    }
}
