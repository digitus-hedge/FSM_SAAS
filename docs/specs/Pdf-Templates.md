# PDT: PDF templates, issuer snapshot and real PDF files (requirements)

**Module requirements** | Register items PDT-01 to PDT-14 (new, not in the Release B register) | Based on Blueprint v3.17 sections 3, 6, 7.7, 7.7a, 7.7b and 11.9 | **Owner answers of December 2026 are in. Nothing is built. Building starts only after the owner signs section 12 and the T-02 prerequisite (D25) is done** | December 2026

Labels in this document use the default words (service request, client, quote, invoice). In the product every renamed word goes through the `term()` helper.

## 1. Purpose and scope

Today the invoice and the quote "PDF" is a web page that prints itself (`window.print()`), and the reports are real PDFs with a plain layout. This module gives **every generated PDF one engine and one look the company can choose**: a template (Classic, Modern or Minimal), a header and footer that repeat on every page with page numbers, and watermarks. It also makes the invoice and quote links return **real PDF files**, attaches them to the emails that send them, and **freezes the issuer's details on a document at the moment it is sent**, so a later change of the company's address or bank never rewrites a document the client already holds.

**In scope**

- PDT-01 one PDF engine (`PdfRenderer`, dompdf) used by the invoice, the quote, the completion certificate and the three reports.
- PDT-02 three built-in templates and the company's choice, with the company's colour from the Branding page.
- PDT-03 header and footer on every page, "Page x of y", a short header after the first page.
- PDT-04 watermarks: DRAFT and VOID always, PAID with a company switch, and an optional company watermark (text or logo).
- PDT-05 company details: the **logo upload on the Branding page**; **legal name, address, tax number and bank details (one text box) in company settings**; footer text and the document title on the Document templates page, which links to the other two.
- PDT-06 the issuer snapshot on invoices and quotes, written when they are sent.
- PDT-07 the invoice and the quote as real PDF files (office, client portal, secure links), replacing the print page.
- PDT-08 the PDF attached to the `invoice.sent` and `quote.sent` emails, through `MessageLogger`.
- PDT-09 secure-link PDFs: inline, no cache, rate limited.
- PDT-10 the field list: nothing the current invoice and quote show may be lost (section 7), with the additions of D6 to D8.
- PDT-11 live preview of the company's template with sample data.
- PDT-12 `pdf:freeze-sent` command that snapshots documents sent before this module.
- PDT-13 tenant isolation on every PDF route.
- PDT-14 plan gate (`brand_pdf`).

**Out of scope**

- **Arabic and right-to-left text.** dompdf does not shape Arabic. English only now (D1). Arabic is its own task.
- Company fonts in PDFs. The PDF font is DejaVu Sans (D2).
- Uploaded-PDF quotes and invoices (source `uploaded_pdf`). They are the company's own files and are sent as they are.
- Excel exports, the daily summary email, the Field View.
- Moving logos, photos and documents to private storage (its own next task).
- A legal "Tax Invoice" (D5).

**Needs first:** the quote and invoice builders, secure links, `MessageLogger` and the queue worker, plan key `brand_pdf` (all built). **Needed by:** nothing yet.

**Sources.** Blueprint v3.17 sections 3, 6, 7.7a, 7.7b, 11.9, decisions 39, 92 and 107; the Currency-and-Payments spec; `CLAUDE.md`; the code as it stood in December 2026.

**What I found in the code before writing this (each has a decision below).**

1. **The invoice and quote "PDFs" are print pages**, not files. Both use flexbox, CSS variables, `color-mix` and Google Fonts, which dompdf cannot read, so they must be rewritten. Reports and the certificate already use dompdf.
2. **No snapshot exists.** `invoices.bank_snapshot_json` exists and two pages read it (the portal invoice and the public invoice), but **nothing ever writes it**, so those pages never show bank details. Quotes have no snapshot column.
3. **The company's legal name, address, tax number and bank details do not exist anywhere.** The `tenants` table has only name, logo path, colour, font, time zone, contact email, phone and country. The invoice and quote views read `legal_name`, `address`, `trn`, `bank_name`, `iban` and `account_number` from the tenant, which are not columns, so **those lines never print today**. A snapshot of fields that do not exist would be empty, so this module first adds them to company settings (D4).
4. **No screen sets the company logo.** `tenants.logo_path` is read by emails and PDFs but nothing in the app writes it. The upload goes on the Branding page (D4).
5. **The customer's tax number never prints, and QA T-02 is not fixed.** The view looks for `trn` or `tax_number` on the client, but the column is `clients.tax_id`. On the client form the **Billing address** box is a second input named `tax_id` (`resources/views/admin/clients/form.blade.php`, lines 228 to 231), so the form never sends `billing_address`, and an address typed there is saved as the tax ID (or refused by the tax ID rule, which allows only letters, digits and dashes). The request class already validates `billing_address`; only the form is wrong. D8 cannot be built until this is fixed (D25).
6. **The title today is "Invoice" and "Quote", not "Tax Invoice".** Blueprint decisions 92 and 107 say Aiywah invoices are pro-forma or customer copies and the legal tax invoice is issued elsewhere. The owner decided on a company setting (D5).
7. **VAT per line and VAT in the base currency are not shown today.** A line shows its tax rate in percent only; the document shows one Tax total. The base-currency total is stored (`base_total`) but not printed. D6 and D7.
8. **The blueprint sentence is missing.** Decision 107 requires "Customer copy. The legal tax invoice is issued separately where the law requires it." The page prints only "— Customer copy —". D9.
9. **The public pages have no rate limit.** `/q/{token}`, `/i/{token}` and their `/pdf` routes have no throttle (only the feedback page has `throttle:20,1`). D10.
10. **The invoice send action creates and emails the links first and sets the status after.** The snapshot has to be written before the first link is made (6.5).

## 2. Decisions to review before building

"Approved" means the owner's answer of December 2026 or a recommendation the owner approved in bulk. **Needs answer** items are only mine, because the spec was silent. Nothing is final until section 12 is signed.

| # | Decision | Status |
|---|---|---|
| D1 | **English only.** No Arabic or right-to-left text in PDFs now. | Approved |
| D2 | **Font.** DejaVu Sans (bundled with dompdf). No company fonts in PDFs now. | Approved |
| D3 | **Engine and links.** The invoice and quote links return a real PDF made by dompdf. The auto-printing page is retired for them. Reports and the certificate move to the same engine. Order of work: invoice and quote, then certificate and reports. | Approved |
| D4 | **Company details (owner).** The **logo upload** is on the Branding page (used by the app, the emails and the PDFs). **Legal name, address, tax number (with its label, default "TRN") and bank details** are in company settings; bank details are **one multi-line text box** for now. The footer text is on the Document templates page, which links to Branding and to company settings. | Approved |
| D5 | **Document title (owner).** A company setting on the Document templates page: **Invoice** (default) or **Tax Invoice**. It applies to invoices only; a quote is always "Quote". **Tax Invoice can be chosen only when the company tax number is filled in**, and the tax number cannot be emptied while the title is Tax Invoice. | Approved |
| D6 | **VAT amount on each line** of an invoice and a quote (new column "VAT"), worked out with the same rules as `DocumentTotals` (tax on the line after its share of the discount, half up). Printed only when the lines add up exactly to the stored Tax total; otherwise the column is left out and only the total shows (older documents). | Approved |
| D7 | **Base currency lines** on a document in another currency: "Tax in {base}" and "Total in {base}" with the rate used ("1 {code} = {rate} {base}"). Tax in the base currency is the stored tax total times the stored rate, rounded to the base currency's decimals (`Money::toBase`); the total is the stored `base_total`. Not printed for documents in the base currency. | Approved |
| D8 | **Customer tax number** prints from `clients.tax_id`, **after the T-02 fix (D25)**. As a guard against old wrong values, it prints only when it fits the client form's own rule (letters, digits and dashes, 5 to 60 characters); an old value that is really an address is not printed. | Approved, after D25 |
| D9 | **Customer copy line (owner).** The sentence "Customer copy. The legal tax invoice is issued separately where the law requires it." shows on an invoice whose title is "Invoice" and is hidden when the title is "Tax Invoice". | Approved |
| D10 | **Rate limit.** `throttle:30,1` for each IP on `/i/{token}`, `/i/{token}/pdf`, `/q/{token}` and `/q/{token}/pdf` (the pages too, which had none). | Approved |
| D11 | **Frozen at send time (owner).** The snapshot holds company name, legal name, address, tax number and its label, the bank details text, the logo path and the document title (D24). Drafts use the live details. A sent document is always drawn from its snapshot. Template, colours, footer text and watermark settings stay live. | Approved |
| D12 | **Snapshot moment.** Written once, at the first send of the document (before any link or email), and never changed by a later send. A document sent before this module has no snapshot (D13). | Approved |
| D13 | **Documents sent before this module (owner).** They keep drawing from the live details until `pdf:freeze-sent --confirm` has run. It snapshots every sent invoice and quote that has none, with the live details of that day, **and skips every company that does not have both a legal name and a tax number filled in (confirmed by the owner)**, listing the skipped companies and what each one lacks. Documents sent before the module are frozen with the title "Invoice" (that is what they were). It writes an audit row for each company, and has `--tenant` and a dry run. Run once at deployment, and again after a skipped company has filled in its details. There is no automatic freeze on first view. | Approved |
| D14 | **Existing `bank_snapshot_json` (owner).** At send time the bank details are also written there (as `{"bank_details": "{the text}"}`), so the portal and public invoice pages, which already read it, show them. Those two pages get a small change so the text keeps its line breaks. | Approved |
| D15 | **Watermarks (owner).** DRAFT and VOID always show, no switch. PAID has a company switch (on by default) and shows only when the invoice is fully paid. One watermark per page; the status watermark wins over the company watermark. | Approved |
| D16 | **When DRAFT shows (owner).** On an invoice before it is sent (`draft`, `pending_approval`, `approved`) and on a quote in `draft`. VOID on an invoice in `void`. Nothing on a quote for any other status. A written-off invoice has no watermark. | Approved |
| D17 | **Company watermark.** Optional: none, text (up to 30 characters) or the logo, with opacity 5 to 30 percent (default 10). It shows on every page of every generated PDF when no status watermark applies. | Approved |
| D18 | **Plans.** `brand_pdf` (Professional and Enterprise) gives the template choice, the logo, the accent colour and the company watermark. Without it every PDF uses the neutral template: company name in plain text, grey lines, no logo or colour. Issuer details, footer text, status watermarks and page numbers show on every plan. | Approved |
| D19 | **Old documents.** A sent document is drawn with today's template and colours and its frozen issuer details. Its numbers never change. | Approved |
| D20 | **Email attachments (owner).** `invoice.sent` and `quote.sent` carry the PDF named `{number}.pdf` (for example `INV-2026-000012.pdf`), built when the queue worker sends the message, still through `MessageLogger`. The log never holds the file. | Approved |
| D21 | **Secure-link PDFs (owner).** Inline, `Cache-Control: no-store`, rate limited (D10). | Approved |
| D22 | **Tests (owner).** Every field of section 7 is checked in the generated PDF; tenant isolation for every PDF route. To read text out of a PDF the tests use `smalot/pdfparser`, added as a development-only package (`composer require --dev`). On this machine composer can hit the Windows file lock noted in `CLAUDE.md`. | Approved |
| D23 | **Preview.** The Document templates page has a Preview button that makes a PDF of a sample invoice with the company's choices. Sample data only. | Approved |
| D24 | **The title is frozen at send time (my proposal).** An invoice sent as "Invoice" must never turn into a "Tax Invoice" later because a company changed a setting, and the reverse. So the snapshot also keeps the document title chosen at the moment of sending, and the Customer copy line (D9) follows the frozen title. A draft uses the live setting. | Approved |
| D25 | **Prerequisite: fix QA T-02 first, as a separate small task.** The client form's Billing address box must be a textarea named `billing_address` (the request class already allows up to 1000 characters), the form saves it to `billing_address`, and the Tax ID box stays alone. Before D8 is switched on, run a check for clients whose `tax_id` does not fit the tax ID rule (an address saved there) and have the owner or the company clean them. In the development database there is one client with neither value. The production data is not known to me. | Approved. The owner is doing it now as a separate task. |

## 3. Who can do what

| Action | Who | Rule |
|---|---|---|
| Open and change Document templates (look, title, footer, watermark) | `settings.manage` full (Company Admin) | Same gate as Branding. Others get 403. |
| Upload or remove the logo (Branding page) | `settings.manage` full | The existing Branding gate. |
| Legal name, address, tax number, bank details (company settings) | `settings.manage` full | The existing company settings gate (`CompanySettingsController::guard`). |
| Download an invoice or quote PDF in the office | Whoever can open it (`invoice.view` and `quote.view` rules already used by those screens) | No new permission. |
| Download a PDF in the client portal | The client roles that can see that document today | Sent invoices only for invoices; the existing narrowing by client and site. |
| Open a secure-link PDF | Anyone with the token | Until the link ends. Never another company's. |
| Run `pdf:freeze-sent` | The developer, from the server | Needs `--confirm`. |

No new permission key.

## 4. Data this module reads and writes

**New columns on `tenant_settings`**

| Column | Type | Notes |
|---|---|---|
| pdf_template | ENUM('classic','modern','minimal') | Default `classic`. |
| pdf_show_paid_watermark | BOOLEAN | Default true (D15). |
| pdf_watermark_mode | ENUM('none','text','logo') | Default `none` (D17). |
| pdf_watermark_text | VARCHAR(30) NULL | |
| pdf_watermark_opacity | TINYINT UNSIGNED | 5 to 30, default 10. |
| pdf_footer_text | VARCHAR(300) NULL | For example registration number, website, a thank-you line. |
| document_title | ENUM('invoice','tax_invoice') | Default `invoice` (D5). Invoices only. |
| legal_name | VARCHAR(190) NULL | (D4) edited in company settings |
| company_address | TEXT NULL | (D4) company settings |
| tax_number | VARCHAR(60) NULL | (D4) company settings |
| tax_number_label | VARCHAR(20) | Default `TRN`. Company settings. |
| bank_details | TEXT NULL | (D4) one multi-line text box, up to 1000 characters. Company settings. |

**New columns on `invoices` and `quotes`:** `issuer_snapshot_json` (JSON NULL) and `issuer_snapshot_at` (TIMESTAMP NULL). The JSON holds `name`, `legal_name`, `address`, `tax_number`, `tax_number_label`, `bank_details`, `logo_path` and (invoices, D24) `document_title`.

**Existing columns used:** `invoices.bank_snapshot_json` (D14), `tenants.name`, `contact_email`, `contact_phone`, `logo_path`, `primary_color`, `base_currency`, `timezone`; `clients.billing_address`, `tax_id`; all invoice and quote columns listed in section 7.

**Files:** the logo is uploaded on the Branding page and stored on the `public` disk under `branding/{tenant_id}/logo-{random}.{ext}` and `tenants.logo_path` points to it. A new upload gets a new name and the old file is **not deleted** (a snapshot may still point to it). JPG and PNG only (no SVG), up to 2 MB, at most 1200 pixels wide (larger is refused with the message in section 9).

**Plan:** no new key. `brand_pdf` exists.

**Audit:** `pdf_settings.updated` (the changed keys, never the text of the footer), `company_details.updated` for the company settings fields (changed keys only, never the bank text), `branding.logo_updated`, `pdf.issuer_frozen` (one row for each company run of `pdf:freeze-sent`, with counts). Sending a document keeps its existing audit rows.

## 5. Screens

### 5.1 Where each thing is set (PDT-02, 03, 04, 05, 11, D4, D5)

**Branding page** (existing, `settings.manage`): a new **Logo** block with the current logo, Upload / Replace and Remove. The logo is used by the app, the emails and the PDFs.

**Company settings page** (existing, `admin.company-settings`, `settings.manage`): a new block **Details printed on documents**: legal name, address, tax number with its label (default "TRN") and **Bank details** (one multi-line text box). Help text: "Documents you have already sent keep the details they were sent with."

**Document templates page** (new, Company Admin only, linked from the Branding page and the settings menu). Four blocks:

1. **Look.** Three cards (Classic: coloured band with the logo; Modern: bar on the left and larger type; Minimal: thin rule, black and white), each with a small thumbnail. Choose one. A Preview button opens a sample invoice PDF (D23). Without `brand_pdf` the cards are locked with "Template choice is not in your plan." and the neutral template is used.
2. **Invoice title.** Invoice (default) or Tax Invoice. Tax Invoice is disabled, with the message in section 9, until the company tax number is filled in.
3. **Footer text** (up to 300 characters).
4. **Watermark.** "Show PAID on paid invoices" (on by default), and Company watermark: None, Text (with the text), or Logo, with opacity. Note: "DRAFT and VOID always show on the documents they belong to."

A line at the top of the page shows the current logo, legal name and tax number as read from the other two pages, each with a link "Change".

### 5.2 The documents

All templates share one structure; only the look changes.

- **Header, first page:** logo (or the company name as plain text), company name, legal name, address, tax number with its label, contact email and phone; on the right the document title and number.
- **Header, later pages:** a one-line header with the company name, the title and the number.
- **Body:** exactly the fields of section 7.
- **Footer, every page:** the footer text, the company name, and "Page x of y".
- **Watermark:** drawn behind the content, centred, turned 45 degrees for text, light enough that the page stays readable.
- Long tables break across pages with the column headings repeated.

### 5.3 Sending (PDT-08)

The Send dialogs do not change. The email carries the PDF as an attachment and still has its button link to the secure page.

## 6. Business rules

### 6.1 The engine (PDT-01, 03, 04)

`PdfRenderer` takes a document type, its data, the tenant and a mode (`live` for drafts and previews, `frozen` for sent documents) and returns PDF bytes. Page size A4. It never reads `Tenant::current()` (the queue worker has none): the tenant is always passed in, and every query it makes names the tenant. The footer text, "Page x of y" and the watermark are added to every page by the engine, not by each view. Money is formatted with `Money::format` and dates as `d M Y`, times in the company's time zone, exactly as the pages do today.

### 6.2 Company details and title (PDT-05, D4, D5)

The details are saved from company settings and the logo from Branding, both by `settings.manage` full; lengths as in section 4; the logo is checked for type and size. Nothing is printed on a document that the company left empty (no empty labels).

Title rule: `document_title = tax_invoice` is refused when `tax_number` is empty, and `tax_number` cannot be emptied while the title is `tax_invoice` (messages in section 9). The title applies to invoices only. The Customer copy sentence (D9) is printed only when the title in force (the snapshot's for a sent invoice, the live one for a draft) is `invoice`.

### 6.3 Status watermarks (D15, D16)

| Document | Status | Watermark |
|---|---|---|
| Invoice | `draft`, `pending_approval`, `approved` | DRAFT |
| Invoice | `void` | VOID |
| Invoice | `paid` and balance zero | PAID, only when the company switch is on |
| Invoice | `sent`, `partially_paid`, `overdue`, `written_off` | none (the company watermark may show) |
| Quote | `draft` | DRAFT |
| Quote | any other | none (the company watermark may show) |
| Reports, certificate | | none (the company watermark may show) |

### 6.4 Drafts and frozen documents (D11, D12, D19)

A draft, a pending-approval or an approved invoice, a draft quote and every preview use the company's live details. A document with a snapshot is drawn from `issuer_snapshot_json` for the issuer block, the bank block, the logo and (invoices) the document title; template, colour, footer text and watermark settings are live. If the snapshot's logo file no longer exists, the company name is printed in plain text.

### 6.5 Sending (PDT-06, D12)

In `InvoicesController::send` and `QuotesController::send`, **before the first link is created**: if the document has no snapshot, write `issuer_snapshot_json` and `issuer_snapshot_at` from the company's live details (including the document title, D24), and (invoices, D14) `{"bank_details": text}` into `bank_snapshot_json` when bank details are filled in. If it already has a snapshot, do nothing. This happens in the same database step as the first link, so no half-sent state is left if it fails.

### 6.6 Email attachment (PDT-08, D20)

`InvoiceSentMail` and `QuoteSentMail` add an attachment built when the message is built, by the queue worker, from the stored token's document (the same code path as the link's PDF). File name `{invoice_number}.pdf` or `{quote_number}.pdf`, characters outside letters, digits, dot, dash and underscore replaced by a dash. The email text keeps its link button. `MessageLogger` is unchanged: the log row holds ids only, never the file, and a retry builds the message and the attachment again from the token. A failure to build the PDF fails the send like any other send error (3 tries, then `failed` in the message log).

### 6.7 Links and downloads (PDT-07, 09, 13, D21)

| Route | Result |
|---|---|
| `admin/invoices/{invoice}/pdf`, `admin/quotes/{quote}/pdf` | PDF, `Content-Disposition: inline` |
| Portal `invoices/{invoice}/pdf` | PDF for the client's own sent invoice |
| Secure links `/i/{token}/pdf`, `/q/{token}/pdf` | PDF inline, `Cache-Control: no-store, private`, `X-Content-Type-Options: nosniff`, `throttle:30,1` |
| Certificate and report PDFs | As today (attachment), now from the same engine |

The file name is `{number}.pdf` everywhere. Every route keeps its present permission and company checks. An invoice that is not sent is never available through the portal or a link. A secure link of another company's document is a 404, on every address.

### 6.8 `pdf:freeze-sent` (PDT-12, D13)

`php artisan pdf:freeze-sent [--tenant=ID] [--confirm]`. Without `--confirm` it only prints, for each company, how many invoices and quotes it would snapshot. With it, for every invoice in a sent state (`sent`, `partially_paid`, `paid`, `overdue`, `written_off`) and every quote with `sent_at` set that has no snapshot, it writes the snapshot from the company's live details (title `invoice`) and, for invoices, `bank_snapshot_json` when empty.

**Skipped companies.** A company that does not have both a legal name and a tax number filled in is skipped entirely and nothing is written for it. The command ends with a list of the skipped companies and what each one lacks ("legal name", "tax number", or both), with the number of documents left unfrozen. It exits with success. Running it again after a company fills in its details freezes that company. One audit row `pdf.issuer_frozen` for each frozen company. It is safe to run again. It sends no message, so it does not need to be on the `MUTED_COMMANDS` list.

### 6.9 Plans and isolation (PDT-13, 14)

Plan gate through `$tenant->hasFeature('brand_pdf')` (D18). Every PDF route is company scoped; the existing route bindings and the token lookups stay. No PDF is stored on a disk: a PDF is made when asked for (D3), except in the email, where the worker makes it.

## 7. The fields that must not be lost (PDT-10)

This is the inventory of today's invoice and quote pages (`resources/views/admin/invoices/pdf.blade.php` and `admin/quotes/pdf.blade.php`), taken from the code before any rewrite. "Prints today" says whether it can actually appear now. A new PDF must show every row whose answer is Yes, and the rows marked New only when their decision is approved.

### 7.1 Invoice

| Field | Source | Prints today | New PDF |
|---|---|---|---|
| Company name | `tenants.name` (or the snapshot) | Yes | Yes |
| Logo, or initials badge when no logo | `logo_path` | Yes if set (nothing sets it) | Yes; plain name when none |
| Legal name | tenant | No (no such column) | Yes, from D4 |
| Company address | tenant | No | Yes, from D4 |
| Company tax number with label | tenant | No | Yes, from D4 |
| Title "Invoice" or "Tax Invoice" (company setting) | `document_title` | "Invoice" only | Yes (D5) |
| Number | `invoice_number` | Yes | Yes |
| Issued | `issued_at`, else `created_at` | Yes | Yes |
| Due | `due_date`, else "—" | Yes | Yes |
| Request | `serviceRequest.sr_number`, else "—" | Yes | Yes |
| Legal # | `legal_invoice_number`, only when set | Yes | Yes |
| Customer name | `client.name` | Yes | Yes |
| Customer address | `client.billing_address` | Yes | Yes |
| Customer tax number | `client.tax_id`, only when it fits the tax ID rule | No (wrong column) | Yes (D8, after D25) |
| Site name and city | `serviceRequest.site` | Yes | Yes |
| Line number | `line_no` | Yes | Yes |
| Description | `description` | Yes | Yes |
| Quantity | `quantity`, trailing zeros removed | Yes | Yes |
| Rate | `unit_rate` in the document currency | Yes | Yes |
| Tax rate of the line, or "—" | `taxRate.rate_percent` | Yes | Yes |
| **VAT amount of the line** | computed (D6) | No | New (D6) |
| Line total | `line_total` | Yes | Yes |
| Subtotal | `subtotal` with the currency code | Yes | Yes |
| Discount (when above zero, shown negative) | `discount_total` | Yes | Yes |
| **Tax (VAT) total** | `tax_total` | Yes | Yes |
| Total | `total` | Yes | Yes |
| Paid | total minus balance, when part paid | Yes | Yes |
| Balance due (part paid; zero when paid; when open and not draft) | `balance`, `status` | Yes | Yes |
| **Tax in the base currency** and **Total in the base currency**, with the rate, for a foreign-currency invoice | `tax_total` x `exchange_rate`; `base_total` | No | New (D7) |
| Payment information block (not for draft, paid, void, written off, or a zero balance): the bank details text (line breaks kept) and the reference | company settings or snapshot | Block yes; bank lines never | Yes, with the bank details text from D4 |
| The fallback sentence "Please reference {number} on your payment. Bank details are available on request." when no bank details | | Yes | Yes |
| Notes (line breaks kept, escaped) | `notes` | Yes | Yes |
| Status stamp PAID and VOID | `status` | Yes (as a stamp) | As watermarks (D15, D16), plus DRAFT |
| Footer: company name, number, "Generated {date time}" | | Yes | Yes, with page numbers |
| "— Customer copy —" | | Yes | The blueprint sentence, only when the title is "Invoice" (D9) |
| Currency code beside amounts | `currency_code` | Yes | Yes |

### 7.2 Quote

| Field | Source | Prints today | New PDF |
|---|---|---|---|
| Company name, logo, legal name, address, tax number | as the invoice | as the invoice | as the invoice |
| Title "Quote" and the number | `quote_number` | Yes | Yes |
| Number | `quote_number` | Yes | Yes |
| Date | `created_at` | Yes | Yes |
| Valid until | `valid_until`, else "—" | Yes | Yes |
| Request | `serviceRequest.sr_number`, else "—" | Yes | Yes |
| Customer name, address, tax number, site and city | as the invoice | as the invoice | as the invoice (D8) |
| Description | `description` | Yes | Yes |
| Quantity | `quantity` | Yes | Yes |
| Unit | `unit` | Yes | Yes |
| Rate | `unit_rate` | Yes | Yes |
| Tax: name and rate of the line (for example "VAT 5%") | `taxRate.name`, `rate_percent` | Yes | Yes |
| **VAT amount of the line** | computed (D6) | No | New (D6) |
| Line total | `line_total` | Yes | Yes |
| Subtotal, Discount (when above zero), Tax, Total, with the currency code | stored totals | Yes | Yes |
| **Tax and Total in the base currency**, with the rate, for a foreign-currency quote | as the invoice | No | New (D7) |
| Terms | `terms` | Yes | Yes |
| Footer: company name, number, "Generated {date time}" | | Yes | Yes, with page numbers |
| DRAFT watermark | `status` | No | New (D16) |

The quote has no "Customer copy" line, no payment block and no status stamp today, and gets none.

### 7.3 Certificate and reports

The certificate and the three reports keep every field they have in `resources/views/reports/pdf/*` and the data classes `ReportData`. They move to the shared header, footer and watermark. Their content and their `report.export` and `brand_pdf` rules do not change.

## 8. API

None. The module is web only.

## 9. Exact messages

| Where | Text |
|---|---|
| Plan | Template choice is not in your plan. |
| Settings help (details, company settings page) | Documents you have already sent keep the details they were sent with. |
| Settings help (watermark) | DRAFT and VOID always show on the documents they belong to. |
| Saved | Document settings saved. |
| Logo wrong type | The logo must be a JPG or PNG file. |
| Logo too big | The logo must be 2 MB or less and at most 1200 pixels wide. |
| Watermark text | The watermark text can be up to 30 characters. |
| Opacity | The opacity must be between 5 and 30. |
| Tax Invoice without a tax number | Enter the company tax number before choosing Tax Invoice. |
| Clearing the tax number | The tax number is needed while the invoice title is Tax Invoice. |
| Invoice copy line (D9) | Customer copy. The legal tax invoice is issued separately where the law requires it. |
| Payment fallback | Please reference {number} on your payment. Bank details are available on request. |
| Email attachment name | {number}.pdf |
| Base currency lines (D7) | Tax in {base} / Total in {base} / 1 {code} = {rate} {base} |
| Command | {n} invoices and {m} quotes would be frozen. Run again with --confirm. / Frozen {n} invoices and {m} quotes. / Skipped {company}: missing {legal name / tax number}. {n} documents not frozen. |
| Link not found | The usual 404 page. |

## 10. Acceptance tests

Tests run on the MySQL test database. To read text from a PDF the tests use `smalot/pdfparser` (D22). Page counts and watermarks are checked by the same package; the look of the three templates is checked by eye (section 11).

### 10.1 Fields (PDT-10)

| # | Test | Expected |
|---|---|---|
| PDT-001 | An invoice with every field filled (one line in the base currency, discount, tax, part paid, notes, legal number, site) | Every row of 7.1 whose "New PDF" is Yes appears in the extracted text, with the right values |
| PDT-002 | A quote with every field filled | Every row of 7.2 appears |
| PDT-003 | An invoice with nothing optional filled | No empty labels; "—" where today's page prints it |
| PDT-004 | Customer tax number | Prints from `clients.tax_id` when it fits the rule; an old value that is an address is not printed |
| PDT-009 | Title and Customer copy line | Title Invoice: "Invoice" and the copy sentence; title Tax Invoice: "Tax Invoice" and no sentence; a sent invoice keeps the title it was sent with (D24) |
| PDT-005 | Paid, void, written off, draft | The payment block shows only for open balances; the right watermark text appears |
| PDT-006 | A foreign-currency invoice and quote | The base currency tax and total lines and the rate appear; a base-currency document has none |
| PDT-007 | VAT per line | The lines add up to the Tax total; when an older document's lines do not, the column is left out |
| PDT-008 | Text in notes, terms and descriptions that looks like HTML (`<script>`) | Printed as plain text |

### 10.2 Templates, header, footer, watermark

| # | Test | Expected |
|---|---|---|
| PDT-010 | Each of the three templates | Returns a valid PDF; the colour comes from the company's colour |
| PDT-011 | A 60-line invoice | More than one page; the header and footer and "Page x of y" on every page; the table heading repeats |
| PDT-012 | Starter plan | Neutral template, no logo or colour, no company watermark; issuer block, footer text, page numbers and status watermarks still present |
| PDT-013 | PAID switch off | A fully paid invoice has no PAID; DRAFT and VOID still show |
| PDT-014 | Part-paid invoice | No PAID |
| PDT-015 | Company watermark text and logo | Shows on a sent invoice; not shown when a status watermark applies |
| PDT-016 | Watermark and settings validation | Opacity outside 5 to 30, text over 30 characters, a bad logo are refused |
| PDT-017 | Title rule | Tax Invoice refused without a tax number; the tax number cannot be cleared while the title is Tax Invoice |
| PDT-018 | Logo on the Branding page | Company Admin uploads, replaces and removes it; a role without `settings.manage` gets 403; the old file stays on disk |
| PDT-019 | Company settings details | Legal name, address, tax number and bank details save and are printed; bank text never appears in the audit row |

### 10.3 Snapshot

| # | Test | Expected |
|---|---|---|
| PDT-020 | Send an invoice | Snapshot and `issuer_snapshot_at` are written before the first link; `bank_snapshot_json` filled |
| PDT-021 | Change the company address and bank after sending | The invoice PDF still shows the old details; a new draft shows the new |
| PDT-022 | Send the same invoice a second time | The snapshot is unchanged |
| PDT-023 | A quote | Same as an invoice (no bank part) |
| PDT-024 | The snapshot's logo file removed | The name prints as plain text; no error |
| PDT-025 | Template and colour change after sending | The sent document follows the new template and colour |
| PDT-026 | `pdf:freeze-sent` | Without `--confirm` it changes nothing; with it every unfrozen sent document of a complete company is frozen; a second run changes nothing; one audit row per frozen company |
| PDT-028 | `pdf:freeze-sent` with a company that lacks a legal name or a tax number | Nothing written for it; it is listed with what it lacks; after it fills them in, a new run freezes it |
| PDT-027 | A draft | Always the live details |

### 10.4 Links, email and the rate limit

| # | Test | Expected |
|---|---|---|
| PDT-030 | Office invoice and quote PDF | `200`, `application/pdf`, starts with `%PDF`, inline, file name `{number}.pdf` |
| PDT-031 | `/i/{token}/pdf` and `/q/{token}/pdf` | Inline PDF, `Cache-Control` contains `no-store`, `nosniff` |
| PDT-032 | 31 requests in a minute from one address to each public route | The 31st is 429 |
| PDT-033 | `invoice.sent` and `quote.sent` | The message has one attachment named `{number}.pdf` that is a real PDF; the message log row has the ids only |
| PDT-034 | A failed send retried from the message log | The retry builds the message and the PDF again |
| PDT-035 | The PDF fails to build | The log row is `failed` with a cleaned error; nothing half-sent |
| PDT-036 | Certificate and the reports | Same content as before; branded only with `brand_pdf` |

### 10.5 Isolation (PDT-13)

| # | Test | Expected |
|---|---|---|
| PDT-040 | Office invoice PDF and quote PDF of another company | 404 |
| PDT-041 | Portal invoice PDF: another company's invoice, another client's invoice in the same company, an invoice that is not sent, a viewer outside the site scope | 404 |
| PDT-042 | `/i/{token}/pdf` and `/q/{token}/pdf` of company A on company B's address, and with an unknown token | 404 |
| PDT-043 | Certificate (office and portal) and each report PDF: another company's record, and another client's request in the same company | 404 |
| PDT-048 | Client form (D25) | The Billing address box saves to `billing_address`; Tax ID saves to `tax_id`; an address no longer lands in `tax_id` |
| PDT-044 | Roles without the permission (Finance on the settings, a technician on a report) | 403 as today |
| PDT-045 | Document templates page | Company Admin only; another company's settings are never read |
| PDT-046 | The email attachment | Built from the token's own company; a token of another company never produces a PDF |
| PDT-047 | Client roles | No route to the settings page |

## 11. Visual check (owner, before sign-off of the build)

I open the generated PDFs as images while building, but the owner decides if they look right. For each template (Classic, Modern, Minimal) look at: a one-page invoice, a 60-line invoice (page 2 header and footer), a part-paid invoice, a paid one, a void one, a draft, a foreign-currency invoice, a quote, the certificate and one report. Also look at the PDF attached to an email on a phone and in a desktop mail program. Anything that does not look right goes back into this document.

## 12. Review and approval

| Item | Name | Date | Answer |
|---|---|---|---|
| Checked against blueprint 3, 6, 7.7a, 7.7b and decisions 39, 92 and 107 | Project owner | | |
| Findings 1 to 10 of section 1 read | Project owner | | |
| D4, D5, D6, D7, D8, D9, D10, D13, D14, D16, D22 answered (done, December 2026) | Project owner | | Yes, as recorded in section 2 |
| **D24** (title frozen at send time) answered | Project owner | | Yes (December 2026) |
| **D25** (fix the client form, QA T-02, as a separate task before building; check old `tax_id` values) answered | Project owner | | Yes. Owner is doing the fix; sign section 12 after it is done. |
| The fields of section 7 are the right list to keep | Project owner | | |
| Developer confirms the module can be built without questions | | | |
