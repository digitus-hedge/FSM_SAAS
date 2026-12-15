<?php

namespace App\Services\Pdf;

use App\Models\Invoice;
use App\Models\Quote;
use App\Models\Tenant;
use App\Models\TenantSetting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * The issuer block of an invoice or a quote (docs/specs/Pdf-Templates.md D4, D11, D12, D24).
 * A draft is drawn from the company's live details; a document that was sent is drawn from the snapshot written at its first send.
 * Never reads Tenant::current(): the company is always passed in (the queue worker has none).
 */
class IssuerDetails
{
    public const KEYS = ['name', 'legal_name', 'address', 'tax_number', 'tax_number_label', 'bank_details', 'logo_path', 'document_title'];

    public static function setting(Tenant $tenant): TenantSetting
    {
        return TenantSetting::query()->where('tenant_id', $tenant->id)->first() ?? new TenantSetting(['tenant_id' => $tenant->id]);
    }

    /** The company's details as they are now. 'tax_invoice' counts only while a tax number exists. */
    public static function live(Tenant $tenant): array
    {
        $s     = self::setting($tenant);
        $taxNo = trim((string) $s->tax_number) ?: null;
        $title = ($s->document_title ?: 'invoice') === 'tax_invoice' && $taxNo ? 'tax_invoice' : 'invoice';

        return [
            'name'             => (string) $tenant->name,
            'legal_name'       => trim((string) $s->legal_name) ?: null,
            'address'          => trim((string) $s->company_address) ?: null,
            'tax_number'       => $taxNo,
            'tax_number_label' => trim((string) $s->tax_number_label) ?: 'TRN',
            'bank_details'     => trim((string) $s->bank_details) ?: null,
            'logo_path'        => $tenant->logo_path ?: null,
            'document_title'   => $title,
        ];
    }

    /** What to print for this document: its snapshot when it has one, else the live details. */
    public static function forDocument(Model $doc, Tenant $tenant): array
    {
        $snap = $doc->issuer_snapshot_json;
        if (is_array($snap) && $snap) {
            return array_merge(array_fill_keys(self::KEYS, null), $snap) + ['frozen' => true];
        }

        return self::live($tenant) + ['frozen' => false];
    }

    /** Write the snapshot once, at the first send (D12). Returns true when it wrote one now. */
    public static function freeze(Invoice|Quote $doc, Tenant $tenant): bool
    {
        if (is_array($doc->issuer_snapshot_json) && $doc->issuer_snapshot_json) {
            return false;
        }

        $live = self::live($tenant);
        $doc->forceFill(['issuer_snapshot_json' => $live, 'issuer_snapshot_at' => now()]);

        // D14: the portal and public invoice pages already read this column as label and value pairs.
        if ($doc instanceof Invoice && $live['bank_details'] && empty($doc->bank_snapshot_json)) {
            $doc->forceFill(['bank_snapshot_json' => ['bank_details' => $live['bank_details']]]);
        }

        $doc->saveQuietly();

        return true;
    }

    /** The logo as a data address for dompdf (JPG and PNG only). Null when there is none or the file is gone. */
    public static function logoData(?string $path): ?string
    {
        if (! $path || ! preg_match('/\.(jpe?g|png)$/i', $path) || ! Storage::disk('public')->exists($path)) {
            return null;
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'png' ? 'png' : 'jpeg';

        return 'data:image/' . $ext . ';base64,' . base64_encode(Storage::disk('public')->get($path));
    }
}
