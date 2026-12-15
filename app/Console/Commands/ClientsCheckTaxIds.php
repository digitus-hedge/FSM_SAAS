<?php

namespace App\Console\Commands;

use App\Models\Client;
use Illuminate\Console\Command;

/** Read-only: lists clients whose tax_id looks like an address. Changes nothing and refuses any write option. */
class ClientsCheckTaxIds extends Command
{
    protected $signature = 'clients:check-tax-ids {--fix : Not supported} {--write : Not supported} {--force : Not supported}';

    protected $description = 'Read-only: list clients whose tax ID looks like an address (spaces, commas, street, road, building, floor). Never writes.';

    public function handle(): int
    {
        if ($this->option('fix') || $this->option('write') || $this->option('force')) {
            $this->error('This command only lists. It never changes data.');

            return self::FAILURE;
        }

        $rows = Client::withoutGlobalScopes()->withTrashed()->whereNotNull('tax_id')->orderBy('tenant_id')->orderBy('id')
            ->get(['id', 'tenant_id', 'client_code', 'name', 'tax_id'])
            ->filter(fn ($c) => preg_match('/[\s,]|street|road|building|floor/i', (string) $c->tax_id))
            ->map(fn ($c) => [$c->tenant_id, $c->id, $c->client_code, $c->name, $c->tax_id])
            ->values()->all();

        if (! $rows) {
            $this->info('No client has a tax ID that looks like an address.');

            return self::SUCCESS;
        }

        $this->table(['Company', 'Client id', 'Code', 'Name', 'Tax ID'], $rows);
        $this->line(count($rows) . ' client(s) listed. Nothing was changed.');

        return self::SUCCESS;
    }
}
