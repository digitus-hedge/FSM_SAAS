<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Role dashboards (docs/specs/Role-Dashboards.md, 3.6): the indexes the dashboard queries read. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            // status and deleted_at ride along so the counts by date are answered from the index alone (the table rows are wide)
            $table->index(['tenant_id', 'created_at', 'status', 'deleted_at'], 'idx_sr_tenant_created');
            $table->index(['tenant_id', 'completed_at', 'status', 'deleted_at'], 'idx_sr_tenant_completed');
            $table->index(['tenant_id', 'client_id', 'status'], 'idx_sr_tenant_client_status');
            $table->index(['tenant_id', 'first_punch_in_at'], 'idx_sr_tenant_punch');       // the response figures
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropIndex('idx_sr_tenant_created');
            $table->dropIndex('idx_sr_tenant_completed');
            $table->dropIndex('idx_sr_tenant_client_status');
            $table->dropIndex('idx_sr_tenant_punch');
        });
    }
};
