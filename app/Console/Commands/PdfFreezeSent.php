<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\Quote;
use App\Models\Tenant;
use App\Services\Audit\AuditLogger;
use App\Services\Pdf\IssuerDetails;
use Illuminate\Console\Command;

/**
 * Freezes the issuer's details on invoices and quotes that were sent before the PDF templates module (docs/specs/Pdf-Templates.md 6.8, D13).
 * A company without both a legal name and a tax number is skipped and listed. Sends no message, so it is not on MUTED_COMMANDS.
 */
class PdfFreezeSent extends Command
{
    protected $signature = 'pdf:freeze-sent {--tenant= : Only this company id} {--confirm : Write the snapshots (without it, only count)}';

    protected $description = 'Freeze the issuer details on sent invoices and quotes that have no snapshot yet';

    private const SENT_INVOICE = ['sent', 'partially_paid', 'paid', 'overdue', 'written_off'];

    public function handle(AuditLogger $audit): int
    {
        $confirm = (bool) $this->option('confirm');
        $tenants = Tenant::query()->when($this->option('tenant'), fn ($q, $id) => $q->whereKey($id))->orderBy('id')->get();
        $skipped = [];

        foreach ($tenants as $tenant) {
            $live    = IssuerDetails::live($tenant);
            $missing = array_values(array_filter([
                $live['legal_name'] ? null : 'legal name',
                $live['tax_number'] ? null : 'tax number',
            ]));

            $invoices = Invoice::withoutGlobalScopes()->where('tenant_id', $tenant->id)->whereIn('status', self::SENT_INVOICE)->whereNull('issuer_snapshot_json');
            $quotes   = Quote::withoutGlobalScopes()->where('tenant_id', $tenant->id)->whereNotNull('sent_at')->whereNull('issuer_snapshot_json');
            $n = (clone $invoices)->count();
            $m = (clone $quotes)->count();

            if ($missing) {
                $skipped[] = [$tenant->name, implode(' and ', $missing), $n + $m];
                continue;
            }
            if (! $confirm) {
                $this->line("{$tenant->name}: {$n} invoices and {$m} quotes would be frozen.");
                continue;
            }

            // Documents sent before this module were "Invoice" (the title is a setting only from now on).
            $details = ['document_title' => 'invoice'] + $live;
            $at      = now();
            $invoices->get()->each(function (Invoice $i) use ($details, $at) {
                $i->forceFill(['issuer_snapshot_json' => $details, 'issuer_snapshot_at' => $at]);
                if ($details['bank_details'] && empty($i->bank_snapshot_json)) {
                    $i->forceFill(['bank_snapshot_json' => ['bank_details' => $details['bank_details']]]);
                }
                $i->saveQuietly();
            });
            $quotes->get()->each(fn (Quote $q) => $q->forceFill(['issuer_snapshot_json' => $details, 'issuer_snapshot_at' => $at])->saveQuietly());

            $audit->log('pdf.issuer_frozen', ['tenant_id' => $tenant->id, 'item_type' => 'tenant', 'item_id' => $tenant->id, 'new' => ['invoices' => $n, 'quotes' => $m]]);
            $this->info("Frozen {$n} invoices and {$m} quotes for {$tenant->name}.");
        }

        foreach ($skipped as [$name, $lacks, $count]) {
            $this->warn("Skipped {$name}: missing {$lacks}. {$count} documents not frozen.");
        }
        if (! $confirm) {
            $this->line('Run again with --confirm.');
        }

        return self::SUCCESS;
    }
}
