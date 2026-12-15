<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TenantSetting extends Model
{
    use \App\Models\Concerns\AppTimezoneDates;

    protected $fillable = [
        'tenant_id', 'reopen_window_days', 'feedback_link_days',
        'client_sign_in_link_hours', 'require_two_factor',
        'overdue_reminders_enabled', 'overdue_first_after_days', 'overdue_repeat_days', 'overdue_max_reminders',
        'pdf_template', 'pdf_show_paid_watermark', 'pdf_watermark_mode', 'pdf_watermark_text', 'pdf_watermark_opacity', 'pdf_footer_text',
        'document_title', 'legal_name', 'company_address', 'tax_number', 'tax_number_label', 'bank_details',
    ];

    protected $casts = ['require_two_factor' => 'boolean', 'overdue_reminders_enabled' => 'boolean', 'pdf_show_paid_watermark' => 'boolean'];

    /** The company's settings row, created with the defaults when it does not exist yet. */
    public static function forTenant(int $tenantId): self
    {
        $setting = static::firstOrCreate(['tenant_id' => $tenantId]);

        // A row just created only holds the attributes we gave it. Reload so the column defaults are filled in.
        return $setting->wasRecentlyCreated ? $setting->fresh() : $setting;
    }
}