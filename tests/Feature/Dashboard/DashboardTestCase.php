<?php

namespace Tests\Feature\Dashboard;

use App\Models\Permission;
use App\Models\ServiceRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserPermissionOverride;
use App\Services\Dashboard\CompanyBoard;
use App\Services\Dashboard\DashboardRange;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Forms\FormsTestCase;

/** Shared set-up for the role dashboard tests. Today is 19 Nov 2026, 14:00 in the company's zone (Asia/Dubai). */
abstract class DashboardTestCase extends FormsTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    /** A request with sensible dates; $over wins. */
    protected function sr(string $status = 'pending', array $over = [], ?Tenant $tenant = null): ServiceRequest
    {
        $t  = $tenant ?? $this->t;
        $cl = $tenant ? $this->makeClient($tenant, 'Other client') : $this->client;
        $sr = $this->makeServiceRequest($t, $cl, $status);
        $sr->forceFill(array_merge(['created_at' => '2026-11-17 08:00:00', 'created_by_user_id' => $this->u['company_admin']->id], $over))->save();

        return $sr->fresh();
    }

    protected function range(string $key = 'last30', ?string $s = null, ?string $e = null): DashboardRange
    {
        return DashboardRange::make($key, $s, $e, 'Asia/Dubai');
    }

    protected function board(string $who = 'company_admin', ?DashboardRange $range = null): array
    {
        return app(CompanyBoard::class)->build($this->t, $this->u[$who], $range ?? $this->range());
    }

    protected function dashboard(string $who = 'company_admin', array $query = [])
    {
        return $this->as($who)->get(route('tenant.dashboard', $query));
    }

    protected function override(User $user, string $key, string $level): void
    {
        UserPermissionOverride::create(['tenant_id' => $user->tenant_id, 'user_id' => $user->id, 'permission_id' => Permission::where('key', $key)->value('id'), 'level' => $level, 'reason' => 'test']);
    }

    protected function at(string $localTime): Carbon
    {
        return Carbon::parse($localTime, 'Asia/Dubai');
    }
}
