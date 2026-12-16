<?php

namespace App\Console\Commands;

use App\Http\Controllers\Tenant\DashboardController;
use App\Models\Client;
use App\Models\Plan;
use App\Models\ProjectSite;
use App\Models\ServiceCategory;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Tenants\SeedStandardRoles;
use App\Support\Tenancy;
use Database\Seeders\PermissionCatalogSeeder;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;

/**
 * Role-Dashboards spec 3.6 (RDB-12): how long each role's dashboard takes for a company with many requests.
 * With no --tenant it builds a sample company (sample-bench, deleted afterwards unless --keep) with --requests requests over 12 months,
 * then opens each role's dashboard cold and warm and prints the time and the number of queries. The target is under 1 second cold.
 * Local and testing environments only. It is not part of the test suite.
 */
class DashboardBenchmark extends Command
{
    protected $signature = 'dashboard:benchmark {--tenant= : Slug of an existing company to measure (nothing is created or deleted)} {--requests=10000} {--keep : Keep the sample company}';
    protected $description = 'Time every role dashboard on a company with many requests (local and testing only)';

    private const ROLES = ['company_admin' => 'Company Admin', 'operations_manager' => 'Operations Manager', 'finance' => 'Finance', 'front_desk' => 'Front Desk'];

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('This command only runs on a local or testing environment.');

            return self::FAILURE;
        }

        $slug = $this->option('tenant');
        $made = false;
        if ($slug) {
            $tenant = Tenant::where('slug', $slug)->first();
            if (! $tenant) {
                $this->error("No company with the address \"{$slug}\".");

                return self::FAILURE;
            }
        } else {
            $this->info('Building the sample company…');
            $tenant = $this->sample((int) $this->option('requests'));
            $made = true;
        }

        $rows = [];
        foreach (self::ROLES as $code => $label) {
            $user = User::where('tenant_id', $tenant->id)->whereHas('role', fn ($q) => $q->where('code', $code))->first();
            if (! $user) {
                $this->warn("No {$label} user in this company, skipped.");
                continue;
            }
            $cold = $this->open($tenant, $user, true);
            $warm = $this->open($tenant, $user, false);
            $rows[] = [$label, $cold['ms'], $cold['queries'], $warm['ms'], $warm['queries'], $cold['ms'] < 1000 ? 'under 1 s' : 'OVER 1 s'];
        }

        $count = DB::table('service_requests')->where('tenant_id', $tenant->id)->count();
        $this->line("Company {$tenant->slug}: " . number_format($count) . ' requests.');
        $this->table(['Role', 'Cold ms', 'Queries', 'Warm ms', 'Queries', 'Target'], $rows);

        if ($made && ! $this->option('keep')) {
            $this->purge($tenant);
            $this->line('Sample company deleted.');
        } elseif ($made) {
            $this->line("Kept. Sign in at /{$tenant->slug}/login (password: password), users: <role>@{$tenant->slug}.test");
        }

        return self::SUCCESS;
    }

    /** Opens the dashboard the way the route does and renders it. @return array{ms: int, queries: int} */
    private function open(Tenant $tenant, User $user, bool $cold): array
    {
        if ($cold) {
            Cache::flush();
        }
        Tenant::setCurrent($tenant);
        Tenancy::applyUrlDefaults($tenant);
        Auth::guard('web')->setUser($user);
        View::share('errors', new ViewErrorBag());

        $request = Request::create("/{$tenant->slug}/dashboard", 'GET');
        $request->setUserResolver(fn () => $user);
        app()->instance('request', $request);

        $queries = 0;
        DB::listen(function () use (&$queries) { $queries++; });
        $start = hrtime(true);
        $response = app(DashboardController::class)->index($request);
        if (method_exists($response, 'render')) {
            $response->render();
        }

        return ['ms' => (int) round((hrtime(true) - $start) / 1e6), 'queries' => $queries];
    }

    /** Removes the sample company. Requests go first: they hold a restrict key on clients and sites. */
    private function purge(Tenant $tenant): void
    {
        DB::table('service_requests')->where('tenant_id', $tenant->id)->delete();
        $tenant->forceDelete();
    }

    private function sample(int $n): Tenant
    {
        if ($old = Tenant::withTrashed()->where('slug', 'sample-bench')->first()) {
            $this->purge($old);
        }
        (new PermissionCatalogSeeder())->run();      // idempotent: the catalog rows the standard roles read
        $plan = Plan::where('code', 'professional')->first() ?? Plan::firstOrCreate(['code' => 'professional'], ['name' => 'Professional', 'is_active' => true, 'features' => ['reports_full' => true, 'contracts' => true, 'multi_currency' => true, 'billing_full' => true]]);
        $tenant = Tenant::create(['slug' => 'sample-bench', 'name' => 'Sample Bench Co', 'status' => 'active', 'source' => 'platform_admin', 'plan_id' => $plan->id, 'base_currency' => 'AED', 'timezone' => 'Asia/Dubai']);
        app(SeedStandardRoles::class)->handle($tenant);

        $users = [];
        foreach (['company_admin', 'operations_manager', 'finance', 'front_desk', 'team_lead'] as $code) {
            $users[$code] = User::create(['tenant_id' => $tenant->id, 'role_id' => \App\Models\Role::where('tenant_id', $tenant->id)->where('code', $code)->value('id'),
                'name' => ucwords(str_replace('_', ' ', $code)) . ' Sample', 'email' => "{$code}@sample-bench.test", 'password' => 'password']);
        }
        $techRole = \App\Models\Role::where('tenant_id', $tenant->id)->where('code', 'field_technician')->value('id');
        $techs = [];
        for ($i = 1; $i <= 24; $i++) {
            $techs[] = User::create(['tenant_id' => $tenant->id, 'role_id' => $techRole, 'name' => 'Technician ' . $i, 'email' => "tech{$i}@sample-bench.test", 'password' => 'password'])->id;
        }

        $clients = [];
        foreach (['Marina Towers', 'Gulf Foods', 'Desert Logistics', 'Palm Clinic', 'Al Noor Hotel', 'Skyline Mall', 'Harbour Port', 'Oasis School', 'Sunrise Villas', 'Metro Office Park'] as $i => $name) {
            $c = Client::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'client_code' => 'B' . ($i + 1), 'name' => $name]);
            $site = ProjectSite::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'client_id' => $c->id, 'site_code' => 'S' . ($i + 1), 'name' => $name . ' main site']);
            $clients[] = [$c->id, $site->id];
        }
        $category = ServiceCategory::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'code' => 'HVAC', 'name' => 'Air conditioning']);

        $statuses = ['pending' => 4, 'quoted' => 2, 'approved' => 4, 'assigned' => 6, 'in_progress' => 6, 'pending_review' => 3, 'awaiting_invoice' => 3, 'rework' => 1, 'completed' => 65, 'cancelled' => 6];
        $bag = [];
        foreach ($statuses as $s => $w) { for ($i = 0; $i < $w; $i++) { $bag[] = $s; } }
        $priorities = ['emergency', 'critical', 'high', 'high', 'medium', 'medium', 'medium', 'low', 'low', 'low'];
        $desk = [$users['front_desk']->id, $users['company_admin']->id, $users['operations_manager']->id];
        $now = now('Asia/Dubai');
        $seq = 0;
        mt_srand(42);

        foreach (array_chunk(range(1, $n), 500) as $chunk) {
            $rows = [];
            foreach ($chunk as $i) {
                $seq++;
                $status = $bag[mt_rand(0, count($bag) - 1)];
                $created = $now->copy()->subMinutes(mt_rand(60, 60 * 24 * 365));
                [$client, $site] = $clients[mt_rand(0, count($clients) - 1)];
                $due = $created->copy()->addHours(mt_rand(4, 72));
                $done = in_array($status, ['completed', 'awaiting_invoice', 'pending_review'], true);
                $punch = in_array($status, ['in_progress', 'completed', 'awaiting_invoice', 'pending_review', 'rework'], true) ? $created->copy()->addMinutes(mt_rand(20, 600)) : null;
                $completed = $status === 'completed' ? $created->copy()->addMinutes(mt_rand(120, 60 * 60)) : null;
                $assigned = in_array($status, ['pending', 'quoted', 'approved', 'cancelled'], true) ? null : $techs[mt_rand(0, count($techs) - 1)];
                $rows[] = [
                    'tenant_id' => $tenant->id, 'sr_number' => 'SR-B-' . str_pad((string) $seq, 6, '0', STR_PAD_LEFT), 'client_id' => $client, 'project_site_id' => $site,
                    'service_category_id' => $category->id, 'title' => 'Sample job ' . $seq, 'status' => $status, 'priority' => $priorities[mt_rand(0, 9)],
                    'coverage_type' => 'out_of_coverage', 'proof_rules_snapshot' => '[]', 'created_by_user_id' => $desk[mt_rand(0, 2)], 'assigned_tech_user_id' => $assigned,
                    'sla_clock_started_at' => $status === 'pending' || $status === 'cancelled' ? null : $created, 'sla_resolution_due_at' => $due, 'sla_response_due_at' => $created->copy()->addHours(2),
                    'first_punch_in_at' => $punch, 'completed_at' => $completed, 'qc_reviewed_at' => $completed,
                    'sla_resolution_breached' => in_array($status, ['in_progress', 'assigned'], true) && $due->lt($now) ? 1 : 0,
                    'scheduled_eta_at' => $assigned ? $now->copy()->startOfDay()->addHours(mt_rand(7, 17))->subDays(mt_rand(0, 3)) : null,
                    'rework_count' => $status === 'rework' || mt_rand(1, 12) === 1 ? 1 : 0,
                    'client_star_rating' => $completed && mt_rand(1, 3) === 1 ? mt_rand(2, 5) : null, 'client_nps_score' => $completed && mt_rand(1, 3) === 1 ? mt_rand(3, 10) : null,
                    'created_at' => $created->copy()->utc(), 'updated_at' => $created->copy()->utc(),
                ];
            }
            foreach ($rows as &$r) {                                       // the connection stores in the application time zone, like Eloquent
                foreach (['sla_clock_started_at', 'sla_resolution_due_at', 'sla_response_due_at', 'first_punch_in_at', 'completed_at', 'qc_reviewed_at', 'scheduled_eta_at', 'created_at', 'updated_at'] as $col) {
                    if ($r[$col] instanceof \Carbon\Carbon) {
                        $r[$col] = $r[$col]->copy()->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
                    }
                }
            }
            unset($r);
            DB::table('service_requests')->insert($rows);
        }

        return $tenant;
    }
}
