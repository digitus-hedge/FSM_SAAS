<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * docs/specs/Asset-QR-Reporting.md section 11: the source "client_qr" (a client reported a problem from an asset's QR label).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE service_requests MODIFY source ENUM('front_desk','client_portal','pm_auto','qr_scan','api','client_qr') NOT NULL DEFAULT 'front_desk'");
    }

    public function down(): void
    {
        if (DB::table('service_requests')->where('source', 'client_qr')->exists()) {
            throw new RuntimeException('Cannot roll back: service requests with the source client_qr exist.');
        }
        DB::statement("ALTER TABLE service_requests MODIFY source ENUM('front_desk','client_portal','pm_auto','qr_scan','api') NOT NULL DEFAULT 'front_desk'");
    }
};
