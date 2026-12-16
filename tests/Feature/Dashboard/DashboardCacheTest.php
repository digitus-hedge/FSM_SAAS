<?php

namespace Tests\Feature\Dashboard;

use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;

/** Role-Dashboards spec 10.7: the 60 second cache, live queue counts and the indexes (RDB-053 to RDB-055). */
class DashboardCacheTest extends DashboardTestCase
{
    #[Test]
    public function rdb_053_a_second_load_inside_60_seconds_does_not_query_again_and_one_after_does(): void
    {
        $this->sr('in_progress');
        $this->assertSame(1, $this->dashboard()->viewData('d')['created']);

        $this->sr('in_progress');
        $this->assertSame(1, $this->dashboard()->viewData('d')['created'], 'kept for 60 seconds');

        Carbon::setTestNow(now()->addSeconds(61));
        $this->assertSame(2, $this->dashboard()->viewData('d')['created']);
    }

    #[Test]
    public function rdb_054_the_queue_counts_beside_the_buttons_are_always_live(): void
    {
        $this->sr('pending');
        $this->assertSame(1, $this->dashboard()->viewData('needs')['total']);

        $this->sr('pending');
        $this->sr('approved');
        $res = $this->dashboard();
        $this->assertSame(2, $res->viewData('needs')['total']);
        $this->assertSame(1, $res->viewData('unassigned'));
        $res->assertSee('2 service requests need action.');
    }

    #[Test]
    public function rdb_054b_each_user_and_range_has_its_own_cache_entry(): void
    {
        $this->sr('pending', ['created_at' => '2026-11-19 08:00:00']);
        $this->assertSame(1, $this->dashboard('company_admin', ['range' => 'today'])->viewData('d')['created']);
        $this->assertSame(1, $this->dashboard('operations_manager', ['range' => 'last30'])->viewData('d')['created']);
        $this->assertSame(1, $this->dashboard('company_admin', ['range' => 'last30'])->viewData('d')['created']);
    }

    #[Test]
    public function rdb_055_the_indexes_exist(): void
    {
        foreach (['idx_sr_tenant_created', 'idx_sr_tenant_completed', 'idx_sr_tenant_client_status'] as $name) {
            $this->assertTrue(Schema::hasIndex('service_requests', $name), $name);
        }
    }
}
