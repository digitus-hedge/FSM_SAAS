<?php

namespace App\Services\Pdf;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\ProjectSite;
use App\Models\ServiceRequest;
use App\Models\TaxRate;
use App\Models\Tenant;

/** A sample invoice that is never saved: the Preview button and the template check (spec D23). Sample data only. */
class PdfSample
{
    public static function invoice(Tenant $tenant, string $status = 'sent'): Invoice
    {
        $rate = new TaxRate(['name' => 'VAT', 'rate_percent' => 5]);
        $mk = function (int $n, string $desc, float $qty, float $unit, float $total) use ($rate) {
            $it = new InvoiceItem(['line_no' => $n, 'description' => $desc, 'quantity' => $qty, 'unit_rate' => $unit, 'line_total' => $total]);
            $it->setRelation('taxRate', $rate);

            return $it;
        };
        $items = collect([
            $mk(1, 'Air conditioner service, 2 units', 2, 150, 300),
            $mk(2, 'Replacement fan motor', 1, 420, 420),
            $mk(3, 'Call-out and travel', 1, 80, 80),
        ]);
        $inv = new Invoice([
            'invoice_number' => 'INV-2026-000123', 'status' => $status, 'currency_code' => $tenant->base_currency ?: 'AED',
            'exchange_rate' => 1, 'subtotal' => 800, 'discount_total' => 0, 'tax_total' => 40, 'total' => 840,
            'balance' => $status === 'paid' ? 0 : 840, 'base_total' => 840, 'notes' => "Thank you for your business.\nWork carried out as agreed.",
        ]);
        $inv->issued_at = now();
        $inv->due_date = now()->addDays(14);
        $inv->setRelation('items', $items);
        $inv->setRelation('client', new Client(['name' => 'Sample Client LLC', 'billing_address' => "12 Example Street\nSample City", 'tax_id' => 'TAX-123456']));
        $sr = new ServiceRequest(['sr_number' => 'SR-2026-000045']);
        $sr->setRelation('site', new ProjectSite(['name' => 'Main Office', 'city' => 'Sample City']));
        $inv->setRelation('serviceRequest', $sr);

        return $inv;
    }
}
