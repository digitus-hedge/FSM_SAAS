<?php

namespace Tests\Feature\Pdf;

use App\Models\ActivityLog;
use App\Models\ClientContact;
use App\Models\Invoice;
use App\Models\InvoiceToken;
use App\Models\MessageLog;
use App\Models\Quote;
use App\Models\QuoteToken;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Services\Pdf\PdfRenderer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;

/** PDT-017 to PDT-048 (spec section 10): the title rule, logo, details, the snapshot, links, email attachment, rate limit and isolation. */
class PdfDeliveryTest extends PdfTestCase
{
    private Tenant $t;
    private $admin;
    private $finance;

    protected function setUp(): void
    {
        parent::setUp();
        $this->t = $this->makeTenant(slug: 'dco');
        $this->admin = $this->makeUser($this->t, 'company_admin');
        $this->finance = $this->makeUser($this->t, 'finance');
    }

    private function contact($doc, string $email = 'pat@client.test'): ClientContact
    {
        return ClientContact::withoutGlobalScopes()->create(['tenant_id' => $doc->tenant_id, 'client_id' => $doc->client_id, 'name' => 'Pat Payer', 'email' => $email, 'is_active' => true]);
    }

    private function sentMessages()
    {
        return Mail::mailer('array')->getSymfonyTransport()->messages();
    }

    /* ---------- title rule, logo, company details ---------- */

    #[Test]
    public function pdt_017_tax_invoice_needs_a_tax_number_and_the_number_stays_while_it_is_chosen(): void
    {
        $this->actingAs($this->admin)->put(route('admin.branding.documents.update'), ['document_title' => 'tax_invoice'])
            ->assertSessionHasErrors(['document_title' => 'Enter the company tax number before choosing Tax Invoice.']);

        $this->details($this->t);
        $this->actingAs($this->admin)->put(route('admin.branding.documents.update'), ['document_title' => 'tax_invoice', 'pdf_footer_text' => 'Hello'])->assertSessionHasNoErrors();
        $this->assertSame('tax_invoice', TenantSetting::where('tenant_id', $this->t->id)->value('document_title'));

        $this->actingAs($this->admin)->put(route('admin.company-settings.update'), ['base_currency' => 'AED', 'reopen_window_days' => 7, 'tax_number' => ''])
            ->assertSessionHasErrors(['tax_number' => 'The tax number is needed while the invoice title is Tax Invoice.']);
        $this->assertSame('100200300400', TenantSetting::where('tenant_id', $this->t->id)->value('tax_number'));
    }

    #[Test]
    public function pdt_016_the_settings_are_validated(): void
    {
        $this->actingAs($this->admin)->put(route('admin.branding.documents.update'), ['document_title' => 'invoice', 'pdf_watermark_opacity' => 99])
            ->assertSessionHasErrors(['pdf_watermark_opacity' => 'The opacity must be between 5 and 30.']);
        $this->actingAs($this->admin)->put(route('admin.branding.documents.update'), ['document_title' => 'invoice', 'pdf_watermark_text' => str_repeat('x', 31)])
            ->assertSessionHasErrors(['pdf_watermark_text' => 'The watermark text can be up to 30 characters.']);
        $this->actingAs($this->admin)->put(route('admin.branding.documents.update'), ['document_title' => 'invoice', 'pdf_footer_text' => 'Thanks', 'pdf_template' => 'modern'])
            ->assertSessionHasNoErrors()->assertSessionHas('success', 'Document settings saved.');
        $this->assertSame('modern', TenantSetting::where('tenant_id', $this->t->id)->value('pdf_template'));
        $this->assertSame(1, ActivityLog::where('tenant_id', $this->t->id)->where('action', 'pdf_settings.updated')->count());
    }

    #[Test]
    public function pdt_018_the_logo_is_uploaded_on_the_branding_page_by_the_company_admin_only(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->post(route('admin.branding.logo'), ['logo' => UploadedFile::fake()->image('logo.png', 300, 100)])->assertSessionHasNoErrors();
        $first = $this->t->fresh()->logo_path;
        $this->assertStringStartsWith('branding/' . $this->t->id . '/logo-', $first);
        Storage::disk('public')->assertExists($first);

        $this->actingAs($this->admin)->post(route('admin.branding.logo'), ['logo' => UploadedFile::fake()->image('b.jpg', 200, 80)]);
        $this->assertNotSame($first, $this->t->fresh()->logo_path);
        Storage::disk('public')->assertExists($first);   // the old file stays: a sent document may point to it

        $this->actingAs($this->admin)->post(route('admin.branding.logo'), ['logo' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors(['logo' => 'The logo must be a JPG or PNG file.']);
        $this->actingAs($this->admin)->post(route('admin.branding.logo'), ['logo' => UploadedFile::fake()->image('wide.png', 1500, 100)])
            ->assertSessionHasErrors(['logo' => 'The logo must be 2 MB or less and at most 1200 pixels wide.']);
        $this->actingAs($this->finance)->post(route('admin.branding.logo'), ['logo' => UploadedFile::fake()->image('l.png', 100, 100)])->assertForbidden();
    }

    #[Test]
    public function pdt_018b_the_logo_prints_on_the_pdf(): void
    {
        Storage::fake('public');
        $this->details($this->t);
        $this->actingAs($this->admin)->post(route('admin.branding.logo'), ['logo' => UploadedFile::fake()->image('logo.png', 300, 100)]);

        $bytes = app(PdfRenderer::class)->invoice($this->fullInvoice($this->t->fresh()));
        $this->assertStringContainsString('/Subtype /Image', $bytes);
    }

    #[Test]
    public function pdt_019_the_company_details_save_in_company_settings_and_the_audit_row_never_holds_them(): void
    {
        $this->actingAs($this->admin)->put(route('admin.company-settings.update'), [
            'base_currency' => 'AED', 'reopen_window_days' => 7, 'legal_name' => 'Acme Trading LLC', 'company_address' => "Line 1\nLine 2",
            'tax_number' => '100200300400', 'tax_number_label' => 'VAT No', 'bank_details' => "Bank: Secret Bank\nIBAN: AE99",
        ])->assertSessionHasNoErrors();

        $s = TenantSetting::where('tenant_id', $this->t->id)->first();
        $this->assertSame('Acme Trading LLC', $s->legal_name);
        $this->assertSame("Bank: Secret Bank\nIBAN: AE99", $s->bank_details);
        $this->assertSame('VAT No', $s->tax_number_label);
        $row = ActivityLog::where('tenant_id', $this->t->id)->where('action', 'company_details.updated')->latest('id')->first();
        $this->assertNotNull($row);
        $this->assertStringNotContainsString('Secret Bank', json_encode($row->getAttributes()));
        $this->actingAs($this->finance)->put(route('admin.company-settings.update'), ['base_currency' => 'AED', 'reopen_window_days' => 7, 'legal_name' => 'Hacked'])->assertForbidden();
    }

    /* ---------- snapshot ---------- */

    #[Test]
    public function pdt_020_021_022_sending_freezes_the_issuer_once_and_a_later_change_does_not_touch_it(): void
    {
        $this->details($this->t);
        $inv = $this->fullInvoice($this->t, null, ['status' => 'approved']);
        $this->contact($inv);

        $this->actingAs($this->finance)->post(route('admin.invoices.send', $inv), ['recipients' => ['Pat Payer']])->assertRedirect();
        $inv = $inv->fresh();
        $this->assertSame('Acme Trading LLC', $inv->issuer_snapshot_json['legal_name']);
        $this->assertSame('invoice', $inv->issuer_snapshot_json['document_title']);
        $this->assertNotNull($inv->issuer_snapshot_at);
        $this->assertSame(['bank_details' => "Bank: Example Bank\nIBAN: AE00 1111 2222"], $inv->bank_snapshot_json);
        $at = $inv->issuer_snapshot_at;

        $this->details($this->t, ['company_address' => 'New Address Tower', 'bank_details' => 'Bank: New Bank', 'document_title' => 'tax_invoice']);
        $text = $this->pdfText(app(PdfRenderer::class)->invoice($inv->fresh()));
        $this->assertStringContainsString('Office 12, Example Tower', $text);
        $this->assertStringContainsString('Bank: Example Bank', $text);
        $this->assertStringNotContainsString('New Address Tower', $text);
        $this->assertStringNotContainsString('Tax Invoice', $text);                       // D24: the title is frozen too
        $this->assertStringContainsString('Customer copy', $text);

        $this->actingAs($this->finance)->post(route('admin.invoices.send', $inv), ['recipients' => ['Pat Payer']])->assertRedirect();   // a second send
        $this->assertEquals($at, $inv->fresh()->issuer_snapshot_at);
        $this->assertSame('Office 12, Example Tower' . "\n" . 'Sample City', $inv->fresh()->issuer_snapshot_json['address']);

        $draft = $this->fullInvoice($this->t, null, ['status' => 'draft']);   // PDT-027: a draft is always live
        $dt = $this->pdfText(app(PdfRenderer::class)->invoice($draft));
        $this->assertStringContainsString('New Address Tower', $dt);
        $this->assertStringContainsString('Tax Invoice', $dt);
    }

    #[Test]
    public function pdt_023_a_quote_is_frozen_at_send_too_and_024_a_missing_logo_file_is_not_an_error(): void
    {
        $this->details($this->t);
        $this->t->forceFill(['logo_path' => 'branding/gone.png'])->save();
        $q = $this->fullQuote($this->t->fresh());
        $this->contact($q);

        $this->actingAs($this->finance)->post(route('admin.quotes.send', $q), ['recipients' => ['Pat Payer']])->assertRedirect();
        $q = $q->fresh();
        $this->assertSame('Acme Trading LLC', $q->issuer_snapshot_json['legal_name']);
        $this->assertSame('branding/gone.png', $q->issuer_snapshot_json['logo_path']);
        $this->assertStringContainsString('DCO Ltd', $this->pdfText(app(PdfRenderer::class)->quote($q)));   // plain name, no error
    }

    #[Test]
    public function pdt_025_the_template_and_colour_stay_live_for_a_sent_document(): void
    {
        $this->details($this->t);
        $inv = $this->fullInvoice($this->t, null, ['status' => 'approved']);
        $this->contact($inv);
        $this->actingAs($this->finance)->post(route('admin.invoices.send', $inv), ['recipients' => ['Pat Payer']]);

        $a = app(PdfRenderer::class)->invoice($inv->fresh());
        $this->details($this->t, ['pdf_template' => 'minimal']);
        $b = app(PdfRenderer::class)->invoice($inv->fresh());
        $this->assertNotSame(md5(preg_replace('/\/(CreationDate|ID)[^\n]*/', '', $a)), md5(preg_replace('/\/(CreationDate|ID)[^\n]*/', '', $b)));
        $this->assertStringContainsString('Office 12, Example Tower', $this->pdfText($b));
    }

    #[Test]
    public function pdt_026_028_freeze_sent_skips_a_company_without_legal_name_and_tax_number_and_lists_it(): void
    {
        $this->details($this->t);
        $done = $this->makeInvoice($this->t, $this->makeClient($this->t, 'Old'), ['status' => 'paid', 'balance' => 0]);   // sent before this module: no snapshot
        $draft = $this->makeInvoice($this->t, $this->makeClient($this->t, 'Old2'), ['status' => 'draft']);
        $bare = $this->makeTenant(slug: 'bare2');
        TenantSetting::updateOrCreate(['tenant_id' => $bare->id], ['legal_name' => 'Only Legal Name']);   // the tax number is missing
        $skippedInv = $this->makeInvoice($bare, $this->makeClient($bare, 'Other'), ['status' => 'sent']);

        $this->artisan('pdf:freeze-sent')->assertSuccessful();   // without --confirm nothing changes
        $this->assertNull($done->fresh()->issuer_snapshot_json);

        $this->artisan('pdf:freeze-sent', ['--confirm' => true])->expectsOutputToContain('Skipped BARE2 Ltd: missing tax number. 1 documents not frozen.')->assertSuccessful();
        $this->assertSame('Acme Trading LLC', $done->fresh()->issuer_snapshot_json['legal_name']);
        $this->assertSame('invoice', $done->fresh()->issuer_snapshot_json['document_title']);
        $this->assertNull($draft->fresh()->issuer_snapshot_json);
        $this->assertNull($skippedInv->fresh()->issuer_snapshot_json);
        $this->assertSame(1, ActivityLog::where('tenant_id', $this->t->id)->where('action', 'pdf.issuer_frozen')->count());
        $this->assertSame(0, ActivityLog::where('tenant_id', $bare->id)->where('action', 'pdf.issuer_frozen')->count());

        $at = $done->fresh()->issuer_snapshot_at;
        $this->artisan('pdf:freeze-sent', ['--confirm' => true])->assertSuccessful();   // safe to run again
        $this->assertEquals($at, $done->fresh()->issuer_snapshot_at);

        TenantSetting::where('tenant_id', $bare->id)->update(['tax_number' => '555666777']);   // once the details are filled in, the company is frozen
        $this->artisan('pdf:freeze-sent', ['--confirm' => true])->assertSuccessful();
        $this->assertSame('555666777', $skippedInv->fresh()->issuer_snapshot_json['tax_number']);
    }

    /* ---------- links, email, rate limit ---------- */

    #[Test]
    public function pdt_030_031_the_office_and_secure_link_pdfs_are_inline_and_never_cached(): void
    {
        $this->details($this->t);
        $inv = $this->fullInvoice($this->t);
        $q = $this->fullQuote($this->t);
        $itok = $this->sendTo($inv, 'pat@client.test');
        $qtok = QuoteToken::create(['tenant_id' => $this->t->id, 'quote_id' => $q->id, 'recipient_name' => 'Pat', 'token' => QuoteToken::generate(), 'sent_via' => 'email', 'sent_at' => now()]);

        foreach ([
            route('admin.invoices.pdf', $inv) => 'INV-2026-000012.pdf', route('admin.quotes.pdf', $q) => 'QT-2026-000007.pdf',
        ] as $url => $name) {
            $res = $this->actingAs($this->finance)->get($url)->assertOk();
            $this->assertSame('application/pdf', $res->headers->get('Content-Type'));
            $this->assertSame('inline; filename="' . $name . '"', $res->headers->get('Content-Disposition'));
            $this->assertStringStartsWith('%PDF', $res->getContent());
        }
        foreach ([$this->onHost($this->t, '/i/' . $itok->token . '/pdf'), $this->onHost($this->t, '/q/' . $qtok->token . '/pdf')] as $url) {
            $res = $this->get($url)->assertOk();
            $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
            $this->assertSame('nosniff', $res->headers->get('X-Content-Type-Options'));
            $this->assertStringContainsString('inline', $res->headers->get('Content-Disposition'));
            $this->assertStringStartsWith('%PDF', $res->getContent());
        }
    }

    #[Test]
    public function pdt_036_the_rate_shows_on_the_office_pdf_and_not_on_the_client_links_of_an_invoice_titled_invoice(): void
    {
        $this->details($this->t);
        $inv = $this->fullInvoice($this->t, null, ['currency_code' => 'USD', 'exchange_rate' => '3.6725', 'base_total' => 3470.51]);
        $tok = $this->sendTo($inv, 'pat@client.test');

        $office = $this->pdfText($this->actingAs($this->finance)->get(route('admin.invoices.pdf', $inv))->assertOk()->getContent());
        $this->assertStringContainsString('1 USD = 3.6725 AED', $office);
        $link = $this->pdfText($this->get($this->onHost($this->t, '/i/' . $tok->token . '/pdf'))->assertOk()->getContent());
        $this->assertStringNotContainsString('3.6725', $link);
        $this->assertStringNotContainsString('Total in', $link);
    }

    #[Test]
    public function pdt_032_each_public_route_stops_at_30_requests_a_minute(): void
    {
        foreach (['/i/nope', '/i/nope/pdf', '/q/nope', '/q/nope/pdf'] as $path) {
            \Illuminate\Support\Facades\Cache::flush();   // a fresh minute for each route
            for ($i = 0; $i < 30; $i++) {
                $this->assertNotSame(429, $this->get($this->onHost($this->t, $path))->status(), "request {$i} of {$path}");
            }
            $this->get($this->onHost($this->t, $path))->assertStatus(429);
        }
    }

    #[Test]
    public function pdt_033_034_the_sent_emails_carry_the_pdf_and_the_log_row_holds_ids_only(): void
    {
        $this->details($this->t);
        $inv = $this->fullInvoice($this->t, null, ['status' => 'approved']);
        $q = $this->fullQuote($this->t);
        $this->contact($inv);
        $this->contact($q, 'pat2@client.test');

        $this->actingAs($this->finance)->post(route('admin.invoices.send', $inv), ['recipients' => ['Pat Payer']])->assertRedirect();
        $this->actingAs($this->finance)->post(route('admin.quotes.send', $q), ['recipients' => ['Pat Payer']])->assertRedirect();

        $names = [];
        foreach ($this->sentMessages() as $sent) {
            $atts = $sent->getOriginalMessage()->getAttachments();
            $this->assertCount(1, $atts);
            $this->assertSame('application/pdf', $atts[0]->getMediaType() . '/' . $atts[0]->getMediaSubtype());
            $this->assertStringStartsWith('%PDF', $atts[0]->getBody());
            $names[] = $atts[0]->getPreparedHeaders()->getHeaderParameter('Content-Disposition', 'filename');
        }
        sort($names);
        $this->assertSame(['INV-2026-000012.pdf', 'QT-2026-000007.pdf'], $names);

        $log = MessageLog::where('tenant_id', $this->t->id)->where('event_key', 'invoice.sent')->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString('%PDF', json_encode($log->getAttributes()));
        $this->assertSame('sent', $log->status);
    }

    #[Test]
    public function pdt_035_a_pdf_that_cannot_be_built_fails_the_send_in_the_log(): void
    {
        $this->details($this->t);
        $inv = $this->fullInvoice($this->t, null, ['status' => 'approved']);
        $this->contact($inv);
        $this->app->bind(PdfRenderer::class, fn () => new class extends PdfRenderer {
            public function invoice(Invoice $invoice, bool $office = false): string { throw new \RuntimeException('boom'); }
        });

        $this->actingAs($this->finance)->post(route('admin.invoices.send', $inv), ['recipients' => ['Pat Payer']]);

        $log = MessageLog::where('tenant_id', $this->t->id)->where('event_key', 'invoice.sent')->first();
        $this->assertNotNull($log);
        $this->assertSame('failed', $log->status);
        $this->assertCount(0, $this->sentMessages());
    }

    /* ---------- isolation ---------- */

    #[Test]
    public function pdt_040_042_another_companys_documents_and_links_are_a_404(): void
    {
        $b = $this->makeTenant(slug: 'eco');
        $this->details($b);
        $invB = $this->fullInvoice($b);
        $qB = $this->fullQuote($b);
        $tokB = $this->sendTo($invB, 'x@b.test');
        $qtokB = QuoteToken::create(['tenant_id' => $b->id, 'quote_id' => $qB->id, 'recipient_name' => 'X', 'token' => QuoteToken::generate(), 'sent_via' => 'email', 'sent_at' => now()]);

        $this->get($this->onHost($b, '/i/' . $tokB->token . '/pdf'))->assertOk();                  // on its own address company B's link works
        $res = $this->actingAs($this->finance);
        $res->get($this->onHost($this->t, '/admin/invoices/' . $invB->id . '/pdf'))->assertNotFound();
        $res->get($this->onHost($this->t, '/admin/quotes/' . $qB->id . '/pdf'))->assertNotFound();
        $this->get($this->onHost($this->t, '/i/' . $tokB->token . '/pdf'))->assertNotFound();      // company B's link on company A's address
        $this->get($this->onHost($this->t, '/q/' . $qtokB->token . '/pdf'))->assertNotFound();
        $this->get($this->onHost($this->t, '/i/unknown-token/pdf'))->assertNotFound();
        $this->get($this->onHost($this->t, '/q/unknown-token/pdf'))->assertNotFound();
    }

    #[Test]
    public function pdt_041_the_portal_pdf_is_only_for_the_clients_own_sent_invoices(): void
    {
        foreach (['client_admin', 'client_viewer'] as $code) {
            Role::firstOrCreate(['tenant_id' => $this->t->id, 'code' => $code], ['name' => $code, 'is_system' => true]);
        }
        $mine = $this->makeClient($this->t, 'Mine');
        $other = $this->makeClient($this->t, 'Other client');
        $user = $this->makeUser($this->t, 'client_admin');
        $user->forceFill(['client_id' => $mine->id])->save();

        $ok = $this->makeInvoice($this->t, $mine, ['status' => 'sent']);
        $draft = $this->makeInvoice($this->t, $mine, ['status' => 'draft']);
        $others = $this->makeInvoice($this->t, $other, ['status' => 'sent']);
        $b = $this->makeTenant(slug: 'fco');
        $foreign = $this->makeInvoice($b, $this->makeClient($b, 'B'), ['status' => 'sent']);

        $res = $this->actingAs($user)->get(route('portal.invoices.pdf', $ok))->assertOk();
        $this->assertSame('application/pdf', $res->headers->get('Content-Type'));
        $this->actingAs($user)->get(route('portal.invoices.pdf', $draft))->assertNotFound();
        $this->actingAs($user)->get(route('portal.invoices.pdf', $others))->assertNotFound();
        $this->actingAs($user)->get($this->onHost($this->t, '/portal/invoices/' . $foreign->id . '/pdf'))->assertNotFound();
    }

    #[Test]
    public function pdt_044_045_047_who_may_open_the_pages_and_the_office_pdfs(): void
    {
        $this->actingAs($this->admin)->get(route('admin.branding.documents'))->assertOk()->assertSee('Document templates');
        $this->actingAs($this->admin)->get(route('admin.branding.documents.preview'))->assertOk();
        $this->actingAs($this->finance)->get(route('admin.branding.documents'))->assertForbidden();
        $this->actingAs($this->finance)->put(route('admin.branding.documents.update'), ['document_title' => 'invoice'])->assertForbidden();

        Role::firstOrCreate(['tenant_id' => $this->t->id, 'code' => 'client_admin'], ['name' => 'client_admin', 'is_system' => true]);
        $client = $this->makeUser($this->t, 'client_admin');
        $inv = $this->fullInvoice($this->t);
        $this->actingAs($client)->get(route('admin.branding.documents'))->assertStatus(403);
        $this->actingAs($client)->get(route('admin.invoices.pdf', $inv))->assertStatus(403);
    }

    #[Test]
    public function pdt_046_the_email_attachment_comes_from_the_tokens_own_company(): void
    {
        $b = $this->makeTenant(slug: 'gco');
        $this->details($b, ['legal_name' => 'Company B Legal']);
        $invB = $this->fullInvoice($b);
        $tok = $this->sendTo($invB, 'b@b.test');

        $mail = new \App\Mail\InvoiceSentMail($tok);
        $att = $mail->attachments()[0];
        $path = '';
        $att->attachWith(fn () => null, function ($data, $attachment) use (&$path) { $path = $data(); });
        $this->assertStringContainsString('Company B Legal', $this->pdfText($path));
        $this->assertStringNotContainsString('Acme Trading', $this->pdfText($path));
    }
}
