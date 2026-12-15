<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// PDF templates (docs/specs/Pdf-Templates.md section 4).
return new class extends Migration {
    public function up(): void
    {
        Schema::table('tenant_settings', function (Blueprint $t) {
            $t->enum('pdf_template', ['classic', 'modern', 'minimal'])->default('classic');
            $t->boolean('pdf_show_paid_watermark')->default(true);
            $t->enum('pdf_watermark_mode', ['none', 'text', 'logo'])->default('none');
            $t->string('pdf_watermark_text', 30)->nullable();
            $t->unsignedTinyInteger('pdf_watermark_opacity')->default(10);
            $t->string('pdf_footer_text', 300)->nullable();
            $t->enum('document_title', ['invoice', 'tax_invoice'])->default('invoice');
            $t->string('legal_name', 190)->nullable();
            $t->text('company_address')->nullable();
            $t->string('tax_number', 60)->nullable();
            $t->string('tax_number_label', 20)->default('TRN');
            $t->text('bank_details')->nullable();
        });

        foreach (['invoices', 'quotes'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->json('issuer_snapshot_json')->nullable();
                $t->timestamp('issuer_snapshot_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['invoices', 'quotes'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['issuer_snapshot_json', 'issuer_snapshot_at']));
        }
        Schema::table('tenant_settings', fn (Blueprint $t) => $t->dropColumn([
            'pdf_template', 'pdf_show_paid_watermark', 'pdf_watermark_mode', 'pdf_watermark_text', 'pdf_watermark_opacity',
            'pdf_footer_text', 'document_title', 'legal_name', 'company_address', 'tax_number', 'tax_number_label', 'bank_details',
        ]));
    }
};
