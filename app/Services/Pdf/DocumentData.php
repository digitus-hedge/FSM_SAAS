<?php

namespace App\Services\Pdf;

use App\Models\Invoice;
use App\Models\Quote;
use App\Models\Tenant;
use App\Services\Currency\Money;
use App\Services\Notifications\EmailContent;

/**
 * Turns an invoice or a quote into the plain array the PDF view prints (docs/specs/Pdf-Templates.md section 7).
 * No view reads a model, so the field list lives in one place and the test can check it.
 */
class DocumentData
{
    public const COPY_LINE = 'Customer copy. The legal tax invoice is issued separately where the law requires it.';
    public const PAYMENT_FALLBACK = 'Please reference %s on your payment. Bank details are available on request.';

    /** @param bool $office true for the office copy: the rate and the base currency lines always show (D7); a client copy shows them only on a Tax Invoice */
    public static function invoice(Invoice $inv, Tenant $tenant, ?array $issuer = null, bool $office = false): array
    {
        $issuer ??= IssuerDetails::forDocument($inv, $tenant);
        $cur = (string) $inv->currency_code;
        $titleKey = $issuer['document_title'] === 'tax_invoice' ? 'tax_invoice' : 'invoice';

        $base = self::common($inv, $tenant, $issuer, $inv->items, 'invoice', $office || $titleKey === 'tax_invoice');
        $paid = max(0, (float) $inv->total - (float) ($inv->balance ?? 0));

        $balanceRow = null;
        if ($paid > 0 && $inv->balance > 0) {
            $balanceRow = $inv->balance;
        } elseif ($inv->status === 'paid') {
            $balanceRow = 0;
        } elseif ($inv->balance > 0 && $inv->status !== 'draft') {
            $balanceRow = $inv->balance;
        }

        $showPay = ! in_array($inv->status, ['draft', 'paid', 'void', 'written_off'], true) && $inv->balance > 0;

        return $base + [
            'type'       => 'invoice',
            'title'      => $titleKey === 'tax_invoice' ? 'Tax Invoice' : 'Invoice',
            'number'     => (string) $inv->invoice_number,
            'meta'       => array_values(array_filter([
                ['Number', $inv->invoice_number],
                ['Issued', ($inv->issued_at ?? $inv->created_at)?->format('j M Y')],
                ['Due', $inv->due_date?->format('j M Y') ?? '—'],
                ['Request', $inv->serviceRequest?->sr_number ?? '—'],
                $inv->legal_invoice_number ? ['Legal #', $inv->legal_invoice_number] : null,
            ])),
            'paid'       => $paid > 0 && $inv->balance > 0 ? self::money($paid, $cur) : null,
            'balance'    => $balanceRow === null ? null : self::money($balanceRow, $cur),
            'balance_paid' => $balanceRow !== null && $inv->status === 'paid' && ! ($paid > 0 && $inv->balance > 0),
            'payment'    => $showPay ? [
                'details'   => $issuer['bank_details'] ? self::lines($issuer['bank_details']) : null,
                'reference' => $inv->invoice_number,
                'fallback'  => sprintf(self::PAYMENT_FALLBACK, $inv->invoice_number),
            ] : null,
            'notes_label' => 'Notes',
            'notes'      => self::lines($inv->notes),
            'copy_line'  => $titleKey === 'invoice' ? self::COPY_LINE : null,
            'watermark_status' => self::invoiceStatusMark($inv),
        ];
    }

    public static function quote(Quote $q, Tenant $tenant, ?array $issuer = null, bool $office = false): array
    {
        $issuer ??= IssuerDetails::forDocument($q, $tenant);

        return self::common($q, $tenant, $issuer, $q->items, 'quote', $office) + [
            'type'    => 'quote',
            'title'   => 'Quote',
            'number'  => (string) $q->quote_number,
            'meta'    => [
                ['Number', $q->quote_number],
                ['Date', $q->created_at?->format('j M Y')],
                ['Valid until', $q->valid_until?->format('j M Y') ?? '—'],
                ['Request', $q->serviceRequest?->sr_number ?? '—'],
            ],
            'paid' => null, 'balance' => null, 'balance_paid' => false, 'payment' => null, 'copy_line' => null,
            'notes_label' => 'Terms',
            'notes'   => self::lines($q->terms),
            'watermark_status' => $q->status === 'draft' ? 'DRAFT' : null,
        ];
    }

    /** Parts the invoice and the quote share: issuer, customer, lines, totals, base currency lines. */
    private static function common(Invoice|Quote $doc, Tenant $tenant, array $issuer, $items, string $kind, bool $showBase): array
    {
        $cur    = (string) $doc->currency_code;
        $client = $doc->client;
        $site   = $doc->serviceRequest?->site;
        $vat    = self::lineTaxes($items, (float) $doc->discount_total, (float) $doc->tax_total, $cur);
        $label  = $issuer['tax_number_label'] ?: 'TRN';

        $taxId = trim((string) ($client?->tax_id ?? ''));
        $taxId = preg_match('/^[A-Za-z0-9\-]{5,60}$/', $taxId) ? $taxId : null;   // D8: an old value that is an address is not printed

        $lines = [];
        foreach ($items as $i => $it) {
            $rate = $it->taxRate?->rate_percent;
            $pct  = $rate ? rtrim(rtrim(number_format((float) $rate, 2), '0'), '.') . '%' : '—';
            $lines[] = [
                'no'    => $it->line_no,
                'desc'  => (string) $it->description,
                'qty'   => rtrim(rtrim(number_format((float) $it->quantity, 2), '0'), '.'),
                'unit'  => (string) ($it->unit ?? ''),
                'rate'  => Money::format($it->unit_rate, $cur),
                'tax'   => $kind === 'quote' && $rate ? trim(($it->taxRate->name ?? 'Tax') . ' ' . $pct) : $pct,
                'vat'   => $vat === null ? null : Money::format($vat[$i], $cur),
                'total' => Money::format($it->line_total, $cur),
            ];
        }

        $baseCur = strtoupper((string) $tenant->base_currency);
        $foreign = $showBase && $baseCur !== '' && strtoupper($cur) !== $baseCur && (float) $doc->exchange_rate > 0;
        $baseLines = null;
        if ($foreign) {
            $baseTotal = $doc->base_total !== null ? (string) $doc->base_total : Money::toBase($doc->total, $doc->exchange_rate, $baseCur);
            $baseLines = [
                'tax'   => Money::format(Money::toBase($doc->tax_total, $doc->exchange_rate, $baseCur), $baseCur),
                'total' => Money::format($baseTotal, $baseCur),
                'base'  => $baseCur,
                'rate'  => '1 ' . strtoupper($cur) . ' = ' . rtrim(rtrim(number_format((float) $doc->exchange_rate, 8, '.', ''), '0'), '.') . ' ' . $baseCur,
            ];
        }

        $addrLines = self::lines($issuer['address']);

        return [
            'issuer' => [
                'name'  => $issuer['name'], 'legal_name' => $issuer['legal_name'], 'address' => $addrLines,
                'tax'   => $issuer['tax_number'] ? $label . ' ' . $issuer['tax_number'] : null,
                'email' => $tenant->contact_email ?: null, 'phone' => $tenant->contact_phone ?: null,
                'logo'  => IssuerDetails::logoData($issuer['logo_path']),
            ],
            'customer' => [
                'name'    => $client?->name ?? '—',
                'address' => self::lines($client?->billing_address),
                'tax'     => $taxId ? $label . ' ' . $taxId : null,
                'site'    => $site?->name ? $site->name . ($site->city ? ', ' . $site->city : '') : null,
            ],
            'currency'  => $cur,
            'lines'     => $lines,
            'show_vat'  => $vat !== null,
            'show_unit' => $kind === 'quote',
            'totals'    => [
                'subtotal' => Money::format($doc->subtotal, $cur),
                'discount' => (float) $doc->discount_total > 0 ? Money::format($doc->discount_total, $cur) : null,
                'tax'      => Money::format($doc->tax_total, $cur),
                'total'    => Money::format($doc->total, $cur),
            ],
            'base_lines' => $baseLines,
            'generated'  => now($tenant->timezone ?: config('app.timezone'))->format('j M Y, H:i'),
            'status'     => (string) $doc->status,
        ];
    }

    /**
     * VAT amount for each line (D6): the rules of DocumentTotals on the stored line totals. Returns null when the lines
     * do not add up exactly to the stored Tax total (an older document), and then the column is left out.
     *
     * @return array<int, string>|null
     */
    public static function lineTaxes($items, float $discount, float $taxTotal, string $cur): ?array
    {
        $dec    = Money::decimals($cur);
        $factor = 10 ** $dec;
        $minor  = fn (float|string $v): int => (int) round(round((float) $v, $dec, PHP_ROUND_HALF_UP) * $factor);

        $keys = [];
        $m    = [];
        foreach ($items as $i => $it) {
            $keys[] = $i;
            $m[$i]  = $minor($it->line_total);
        }
        if (! $keys) {
            return null;
        }
        $subtotal = array_sum($m);
        $disc     = max(0, min($minor($discount), $subtotal));
        $last     = end($keys);
        $given    = 0;
        $out      = [];
        $sum      = 0;
        foreach ($keys as $i) {
            if ($i === $last) {
                $share = $disc - $given;
            } else {
                $share  = $subtotal > 0 ? (int) round($disc * $m[$i] / $subtotal) : 0;
                $given += $share;
            }
            $pct = (float) ($items[$i]->taxRate?->rate_percent ?? 0);
            $t   = $minor((($m[$i] - $share) / $factor) * $pct / 100);
            $sum += $t;
            $out[$i] = number_format($t / $factor, $dec, '.', '');
        }

        return $sum === $minor($taxTotal) ? $out : null;
    }

    /** Text split into lines, so the view prints each with {{ }} and no raw HTML. */
    public static function lines(?string $text): array
    {
        $text = trim((string) $text);

        return $text === '' ? [] : array_values(preg_split('/\R/', $text));
    }

    private static function money(float|string $v, string $cur): string
    {
        return Money::format($v, $cur);
    }

    /** D16: DRAFT before an invoice is sent, VOID when void, PAID when fully paid (the company switch is applied by the renderer). */
    private static function invoiceStatusMark(Invoice $inv): ?string
    {
        return match (true) {
            in_array($inv->status, ['draft', 'pending_approval', 'approved'], true) => 'DRAFT',
            $inv->status === 'void'                                                  => 'VOID',
            $inv->status === 'paid' && (float) $inv->balance <= 0                    => 'PAID',
            default                                                                  => null,
        };
    }
}
