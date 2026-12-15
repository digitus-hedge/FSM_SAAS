# Aiywah FSM: project history

Written 28 November 2026 from `CLAUDE.md`, everything under `docs/`, the git history (76 commits, 17 Oct to 26 Nov 2026) and the owner's planning notes.
Anything marked **(inferred)** was worked out, not read in a file or a commit. Anything marked **(owner)** comes from the owner's planning notes and is not recorded in the repo.

---

## 1. Overview

### 1.1 The product

Aiywah FSM is a multi-tenant field service management SaaS sold to many companies. It covers the whole job: request, approval, assignment, field proof (GPS punch, photos, checklist, signature), quality check, quote, invoice, payment and reports (blueprint section 2). It is built for facility management, HVAC, MEP, equipment service and similar trades. Field users work in a mobile web Field View. Office staff use the company web app, clients use a portal, and the platform owner uses a console.

**Origins (owner).** Epoch Technical ran its lab and site-visit work on Google Sheets. Before Laravel there was a PHP staging build in the "Hedge" style at `technicalsuite.digit-us.com/epoch/`. The product blueprint (v3.17, Phase 1) splits the work into Releases A, B and C (blueprint section 5).

### 1.2 Stack

| Layer | What is used | Source |
|---|---|---|
| Framework | Laravel 12, PHP 8.2+, Blade, Vite | CLAUDE.md, blueprint 3 |
| Database | MySQL, one database, `tenant_id` on company tables, `BelongsToTenant` global scope | CLAUDE.md |
| Auth | Session guards `web` and `platform`. Sanctum is installed (`config/sanctum.php`, commit ef88585), but the API is not built | CLAUDE.md, git |
| Permissions | Own signed matrix (`permissions`, `role_permissions`, `user_permission_overrides`). Spatie permission is installed but not used for checks | CLAUDE.md |
| PDF | dompdf (reports, B8 D3), plus the quote and invoice PDFs | RSP spec |
| Excel | phpspreadsheet through `Services/Export/XlsxExporter` | CLAUDE.md |
| Exchange rates | `config/rates.php`, default provider `open_er_api` (`RATES_PROVIDER`) | config |
| QR | `public/js/jsQR.js` (camera decoding, commit 1ba8791) | git |
| Queue | Database queue (`QUEUE_CONNECTION=database`). Carries every email through `Jobs/SendLoggedMail` | CLAUDE.md |

### 1.3 Hosting and environments

| Environment | Address | Notes |
|---|---|---|
| Earlier staging (before Laravel) | `technicalsuite.digit-us.com/epoch/` | Hedge-style PHP build (owner) |
| Local development | `http://localhost:8000/{slug}/...`, console `/admin`, central login `/login` | Windows with WAMP (`c:\wamp64`, inferred from the path). Started port based, then subdomains, now paths (section 4.1) |
| Tests | MySQL database `fsm_saas_test` | `phpunit.xml`. The test base classes refuse any database whose name does not end in `_test` |
| Production | `https://fsm.aiywah.com` on a Contabo VPS | Live since 21 Nov 2026 (owner). Path mode since 26 Nov 2026. Commits labelled "live error fix" and "live fix" on 2 and 3 Nov point to an earlier live or staging server **(inferred)** |

### 1.4 Governance files

| File | Purpose | Since |
|---|---|---|
| `CLAUDE.md` | Working rules, architecture notes, status, gotchas. It is the running record of what is built. | 19 Nov (2f62549), updated in most later commits |
| `docs/specs/blueprint.md` | Product blueprint v3.17 (23 Oct 2026, Digit-Us Operations). Scope, rules, schema, decisions 1 to 118 in section 14, permission matrix in Appendix B | added to git 19 Nov (2f62549), changed 20 Nov (814346c) |
| `docs/specs/Release-B-Overview.md`, `Release-B-Scope-Register.xlsx` | Release B scope: 124 items in 10 slices, waves, risks (24 Oct 2026) | 19 Nov (2f62549) |
| `docs/specs/*.md` module specs | B2 Contracts (12 Nov), B3, B4, B6, B7, B8, B9 (19 Nov). Each has a decision table, rules, messages and acceptance tests. Flow diagrams: `*-Flow.png` | 19 to 20 Nov |
| `docs/specs/Permission-Matrix-Versions.md` | Version log of the signed matrix | 20 Nov (814346c) |
| `database/seeders/data/permission_matrix.csv` | The signed permission matrix itself (43 keys) | changed 20 Nov |
| `config/tenancy.php` (`reserved`) | Reserved first path segments and company addresses | 26 Nov |
| `tests/Feature/Security/*`, `tests/Feature/Tenancy/PathTenancyTest.php` | Guard tests: every route behind sign-in, the screens against the matrix, record-level narrowing, tenancy | 19 and 26 Nov |

**Not in the repo:**
- `docs/decisions.md` does not exist. The decisions in section 5 come from the blueprint, the specs, CLAUDE.md and the owner's notes.
- The Release A module specs the blueprint names are not in `docs/`: TEN-ACC (tenancy and accounts), SRL (service requests), the Field View spec, Notifications, Master data, QIN (quotes and invoices), CLP (client portal), DSH (dashboards).
- `.env.example` was deleted on 23 Oct (94ff784). The README is the Laravel default.

---

## 2. Timeline

Authors in git: `digitus-hedge`, `Jafar`, `Shilpa` and `Dhanush`. Times are commit dates (+05:30). Merge commits are listed only where they resolved something.

### Week of 17 Oct: foundation

| Date | Commit | What |
|---|---|---|
| 17 Oct | 49ab1c2 | First commit: Laravel 12 skeleton |
| 17 Oct | 8a4aca2 | Platform owner login and dashboard. `Tenant` model, `TenantResolver`, `BelongsToTenant`, `TenantIsolationTest` |
| 17 Oct | d1c0330 | Master data tables: clients, contacts, project sites, vendors, service categories, SLA policies, business hours, holidays, expense categories, hold reasons, tax rates |
| 17 Oct | d3f15b4 | Company dashboard, members, login history, first role and permission seeders (Spatie tables) |
| 17 Oct | (docs) | Permission matrix Draft 2 signed off by Kiran E (BA - PM), no changes (blueprint decision 15) |
| 19 Oct | 4739c29 | Service categories brought to blueprint v3.3, unique expense category names |
| 20 Oct | e081365 | Master data screens (clients, contacts, sites, categories, SLA policies, tax rates). `service_requests` table |
| 20 Oct | ef88585 | Roles and permissions rebuilt: `PlatformUser`, `Plan`, `Role`, `RolePermission`, `UserPermissionOverride`, `ProvisionCompany` job, `CompanyAddress` rule, `AuditLogger`, `SeedStandardRoles`. The Spatie tables and the membership table were removed |
| 20 Oct | 0892a18, 61fe3b1 | API route merge conflict. Expense categories, hold reasons, business hours, holidays and vendor screens |
| 22 Oct | a4766b7 | Two-factor sign-in, devices, audit log page, roles page, `ForcePasswordChange`, secure links, `activity_logs`, `tenant_settings`, `tenant_sequences`, usage counters, vocabulary |
| 22 Oct | e5f4569 | Web page error fix |
| 23 Oct | 94ff784 | Authenticator fixes, invitation email. `.env.example` deleted |
| 23 Oct | d74df63 | Service request create, list and detail. Attachments |
| 23 Oct | 2003cc0 | User creation bug fix |
| 24 Oct | 3fa84b9, a5d5ebc | Two-factor and layout fixes, database config |
| 24 Oct | 3ef3a19 | CSV user import, `PermissionMatrix` service |
| 24 Oct | 923dffb | Request tables: assets, punches, expenses, status history, notes, reschedules, signature waiver codes |

### Week of 26 Oct: field work, quotes and invoices

| Date | Commit | What |
|---|---|---|
| 26 Oct | 52b69d3 | Technician jobs (`Technician/JobsController`), `RouteTechnicianMobile`, terminology table, request events, hold start |
| 27 Oct | a72a924, 0a4934f | Quotes (builder, upload, PDF, public quote link), request review, expense review, geofence override requests, field event log, `exchange_rates`, billing status |
| 27 Oct | 3a9c99d | Hold reason seeder and request page fix |
| 28 Oct | 49276ba | Invoices (builder, upload, PDF, public link), payments, client sign-in by emailed link, client dashboard |
| 29 Oct | 4003e0c | Quote PDF fixes, site code optional |
| 29 Oct | 507b2c7 | Team Lead login and team page. Punches, geofence override and field event models |
| 29 Oct | 744abb6 | Billing status (`paid` added) |
| 31 Oct | 7590b6e | Field login for technicians and team leads (`FieldLoginController`), new field design system |
| 31 Oct | 7d8c8e8, 970260b | `term()` helper (`app/Helpers/terminology.php`). Client and site CSV import, always-enforce geofence on a site |
| 31 Oct | 59165fe | Company branding: global font and colour, `brand_fonts`, team lead categories |

### Week of 2 Nov: "Release A final"

| Date | Commit | What |
|---|---|---|
| 2 Nov | 5b798fa | Merge, `routes/web.php` conflict resolved |
| 2 Nov | a64cc5c | "release a final": quote, invoice and field screen polish |
| 2 Nov | f5efed2, 5bd179c, 49d80f0 | Migration fixes (user devices, reschedules), login history `user_type` ("live error fix") |
| 2 Nov | 16a4200 | Clients and jobs controller update |
| 3 Nov | 3c366ab | "live fix": tenant resolver, user devices, seeder |
| 3 Nov | a1f6d46 | Company Admin dashboard, Operations queue |
| 3 Nov | bf5dfef | Design changes |
| 4 Nov | b6e36cb | Team lead web dashboard: requests, conflicts, overrides |
| 5 Nov | ae8e779 | Team lead raises requests. User management moved to `tenant/users` |
| 7 Nov | fbed9f5 | Client portal (requests, raise, quotes, invoices), `DenyClientRole`, quote and invoice emails, QC and rework columns, error pages |
| 9 Nov | d5ba52a | "release a final testing and fixes": company settings, Usage page and `usage:refresh`, reopen fields, status history model. Migration files renamed |
| 10 Nov | edaa334, c9d8e2d, 4346583 | 500 error fixes (dashboard, request, portal, public quote) |

### Week of 11 Nov: Release B begins (B1, B2, B5)

| Date | Commit | What |
|---|---|---|
| 11 Nov | 1ba8791 | **B1 Assets**: assets, Asset 360, QR landing, labels, import with preview, technician scan, `EnsurePlanFeature`, plan keys for assets |
| 12 Nov | 6df88d2 | **B2 Contracts**: contracts tables, `ContractCoverage`, contracts plan key. The B2 spec is dated 12 Nov |
| 13 Nov | f7d62da | Contracts daily job (`contracts:daily`), in-app notifications (`NotificationService`, `config/notifications.php`, `user_notifications`) |
| 16 Nov | 1bbe008 | **B5 Dispatch**: calendar, workload, settings, time off, `TechnicianSuggester` |
| 17 Nov | 5f4d5e0 | Shared theme (`layouts/_theme`, `_brand_font`, `_tablet`), `PlatformHostOnly` middleware |
| 19 Nov | c7aabaf | "domain changes": workspace picker page (subdomain mode) |

### 19 and 20 Nov: security clean-up, B7, B3, B4, B6, B8, SLA, Release A gaps

| Date | Commit | What |
|---|---|---|
| 19 Nov | 2f62549 | **Security clean-up and B7 Currency and payments** (153 files). `EnsurePermissionLevel` (`level:` route gate), `PermissionLevel`, `ServiceRequestAccess`, `UserAdminScope`, `CentralLoginController`. Currencies and rates, payments ledger, aging, overdue reminders (`rates:fetch`, `invoices:overdue-daily`), `DocumentTotals`, `Money`, `XlsxExporter`. Security tests (`RouteAuthTest`, `ScreenPermissionsTest`, `ServiceRequestActionsTest`, `UserAdminScopeTest`) and 18 currency tests. `CLAUDE.md`, blueprint, Release B overview and register, B2/B7/B9 specs added to git |
| 19 Nov | 81f5c83 | B3, B4, B6 and B8 specs (owner changes applied) |
| 19 Nov | ad31576 | **B3** Forms, approvals and batch requests |
| 19 Nov | c7bff99 | **B4** Preventive maintenance, calendar based (`pm:daily`) |
| 19 Nov | eef1b2f | **B6** Multi-trade, vendors, depot |
| 19 Nov | 84173d4 | **B8** Reports, daily summaries, notification preferences (`summary:daily`, `digest:send`) |
| 20 Nov | 9331aa4, 53ac856 | PHPUnit memory limit 1024M |
| 20 Nov | 5dceb12 | **SLA clock and alerts** (`SlaClock`, `SlaMonitor`, `sla:check`, `sla:recalculate`), B2 follow-up (client contracts page, renewal), dispatch reschedule email, workload limits, request export tests, plan limit warnings |
| 20 Nov | 814346c | **Release A gaps**: time-zone fix, feedback link, message log, request export key (`sr.export`, matrix version 3), impersonation, `TenantUrl` |
| 20 Nov | 4d431eb | **Emails replace WhatsApp**: shared layout, `ClientEventMail`, `OneTimeCodeMail`, `EventMessages`, mute switch, `/dev/emails` preview, queued sending |
| 20 Nov | 3e02ab0 | "end of 20": company brand on public and portal pages (`_public_brand`), old email views removed |
| 20 Nov | 0750fd8 | Platform console branding (`platform_users.brand_color`, `font_key`, `Platform\BrandingController`) |
| 20 Nov | ec32ba4 | CLAUDE.md updated with every change |

### 21 to 26 Nov: go-live and path tenancy

| Date | Commit | What |
|---|---|---|
| 21 Nov | (owner) | Live at `fsm.aiywah.com` on Contabo. Two bug lists came in: platform (22 items) and company (29 items) |
| 21 Nov | 7f62622 | Go-live fixes: wider reserved company addresses (`CompanyAddress::RESERVED`), two-factor reset route (`two-factor.reset`, throttled) and setup page, quote workflow (`QuotesController`), `pending_invoice` billing status (migration `2026_11_21_090000`), request page and status history, company login page |
| 21 Nov | cfa5a28 | Live migration error fix (impersonation sessions) |
| 24 Nov | (owner) | QA report: 37 bugs (2 critical, 8 high), split into 11 fix prompts in priority order |
| 26 Nov | d491e12 | **Path tenancy** (`fsm.aiywah.com/{slug}/`): `config/tenancy.php`, `App\Support\Tenancy`, routes split into `central.php`, `platform.php` and `tenant.php`, `ConfigureSessionCookie`, `RedirectLegacyTenantUrls`, `LegacyLinkController`, `PathTenancyTest` |
| 26 Nov | a50c294 | Demo sign-in hints removed from the company and platform login pages. Tests adjusted to path mode |
| 26 to 28 Nov | none | No commits. The working tree is clean |

---

## 3. Release A and Release B status

### 3.1 Release A (Core Loop)

The owner considered Release A complete in November (commits a64cc5c on 2 Nov and d5ba52a on 9 Nov are labelled "release a final"). A gap check on 20 Nov (owner) found nine missing items. Five were built that day.

| Item | Status | Proof |
|---|---|---|
| Tenancy, plans, provisioning, auth, two-factor, devices, roles | Done | `ProvisionCompany`, `TwoFactorController`, `DeviceService`, `SeedStandardRoles` |
| Master data, CSV import (clients, sites, users) | Done | `ClientImportController`, `ProjectSiteImportController`, `UserImportController` |
| Request lifecycle, QC, rework, reopen, holds | Done | `ServiceRequestController`, `RequestsReviewController`, migrations of 7 and 9 Nov |
| Field View (punch, photos, signature, expenses) | Done (online) | `Technician/JobsController`, `FieldLoginController` |
| Quotes, invoices, payments, client portal | Done | `QuotesController`, `InvoicesController`, `Client/ClientPortalController` |
| Dashboards, usage page | Done | `Tenant/DashboardController`, `OperationsQueueController`, `UsageController` |
| SLA alerts (they never fired before) | Done 20 Nov | `Services/Sla/*`, `sla:check`, `tests/Feature/Sla/*` |
| Feedback link | Done 20 Nov | `PublicFeedbackController`, `FeedbackLinks`, migration `2026_11_28_100002` |
| Message log with retry | Done 20 Nov | `MessageLogger`, `/manage/message-log`, migration `2026_11_28_100001` |
| Request Excel export | Done 20 Nov | `sr.export`, `RequestExportTest` |
| Impersonation | Done 20 Nov | `Services/Platform/Impersonation`, `EnforceImpersonation`, migration `2026_11_28_100003` |
| Prepare-my-day | Pending | No code found |
| Offline event queue (service worker, IndexedDB) | Pending | No service worker or manifest in `public/` |
| Web Push (VAPID) | Pending | Push today is a browser notification while the app is open (B8 D12) |
| REST API `/api/v1/` | Pending | `routes/api.php` has one route |
| WhatsApp (own Meta account, templates) | Paused | Replaced by email (section 4.4) |
| Signature-waiver code flow, one-time field login | Pending | The code email (`OneTimeCodeMail`) is ready (CLAUDE.md) |
| WhatsApp health board (blueprint 7.9a) | Not built **(inferred)**: no code found, and it depends on WhatsApp | |

### 3.2 Release B (Depth)

The order the owner gave was B9 first with the payment gateway held, then B7, B3, B4, B6 and B8, then the gaps in B1, B2 and B5 (owner). Git shows B1, B2 and B5 first built 11 to 16 Nov, before B7 (19 Nov), with B2 and B5 completed on 20 Nov.

No spec in `docs/specs/` has its approval columns filled in. Every spec still reads "Decisions proposed, waiting for owner approval". The code follows the recommended answers and the "Decided" notes in each spec's owner questions.

| Slice | Status | Proof | What is missing |
|---|---|---|---|
| B1 Assets and QR | Done (API pending) | 1ba8791. `AssetsController`, `Asset360Controller`, `AssetImportController`, `AssetLabelsController`, `QrController`, `Technician/ScanController`. Migrations `2026_11_11_*`. Photo, specifications and meter fields 20 Nov (`AssetFormFieldsTest`) | API |
| B2 Contracts and coverage | Done (API pending) | 6df88d2, f7d62da, 5dceb12. `ContractsController`, `ContractCoverage`, `ContractDailyJob` (`contracts:daily`), `Client/ClientContractsController`. Migrations `2026_11_12_*`. Tests in `tests/Feature/Contracts` | API. Spec approval (auto-renew D12 and D13 were an open owner question) |
| B3 Forms, approvals, batch | Done (API pending) | ad31576. `Services/Forms/*`, `Services/Approval/*`, `FormTemplatesController`, `ApprovalRulesController`, `Technician/ChecklistController`. Migrations `2026_11_21_10000{1,2,3}` | API. The approval amount limit is stored but not applied (FAB D20) |
| B4 Preventive maintenance | Done, calendar only (API pending) | c7bff99. `Services/Maintenance/*`, `PmSchedulesController`, `pm:daily`. Migrations `2026_11_22_*` | API. Meter-based schedules are Release C |
| B5 Dispatch and scheduling | Done | 1bbe008, 5dceb12. `DispatchController`, `TimeOffController`, `TechnicianSuggester`. Migrations `2026_11_15_*`, `2026_11_26_100001` | No spec file in `docs/specs` |
| B6 Multi-trade, vendors, depot | Done (partly) | eef1b2f. `Services/Trades/*`, `DepotController`, `VendorSpendController`, `EnsureVendorActive`. Migration `2026_11_23_100001` | Depot screens in the Field View, API. The vendor technician count on the vendors list was left out (MVD spec) |
| B7 Currency and payments | Done, Parts 1 and 2 (API pending) | 2f62549. `CurrenciesController`, `PaymentsLedgerController`, `AgingReportController`, `ReminderSettingsController`, `InvoiceRemindersController`, `Services/Currency/*`, `Services/Billing/*`. Migrations `2026_11_19_*`, `2026_11_20_*` | API (spec section 8) |
| B8 Reports, summaries, preferences | Done, no WhatsApp (API pending) | 84173d4. `Services/Reports/*`, `ReportsController`, `SummarySettingsController`, `NotificationPreferencesController`, `summary:daily`, `digest:send`. Migration `2026_11_24_100001` | Reports API, real Web Push |
| B9 Checkout and billing | Pending. Gateway paused | Spec only: `docs/specs/Checkout-and-Billing (3).md` (19 Nov draft). The set-up job already ignores a checkout reference it has used before (`ProvisionCompany`, TEN D24). No gateway, subscription or webhook code in the repo | All of it. Razorpay was chosen, then paused (owner). The owner says B9 was started first, but no B9 code beyond the provisioning hook is in git **(inferred: never committed, or only the spec)** |
| B10 Hardening and acceptance | Pending | No acceptance scenario tests (11 to 17) and no pilot replay set. Security and tenancy guard tests exist (section 6) | Everything in the slice |

Also left out of Release B (CLAUDE.md): guided WhatsApp sign-up (B9, needs Aiywah's own verified Meta business account).

---

## 4. Architecture changes

### 4.1 Tenancy

| Stage | When | How |
|---|---|---|
| Port based locally | October (owner) | Not visible in git **(inferred: local setup only)** |
| Tenant resolver and global scope | 17 Oct (8a4aca2) | `TenantResolver`, `BelongsToTenant`, `TenantIsolationTest` |
| Subdomains `{slug}.fsm.aiywah.com` | Oct to 26 Nov | `PlatformHostOnly` (17 Nov) kept the console off company hosts |
| Central login, Zoho style | 19 Nov (c7aabaf, 2f62549) | One sign-in link checks email and password across companies, shows a workspace picker (`choose-workspace`), then hands off with a 60-second one-time token to the company address (`CentralLoginController::attempt/choose/handoff/consume`) |
| Paths `fsm.aiywah.com/{slug}/` | 26 Nov (d491e12) | The subdomain DNS had been removed (owner). `TENANCY_MODE=path` (default). Routes split into `central.php`, `platform.php` and `tenant.php` (prefix `{tenant}`). One session cookie for each company path (`fsm_co_{slug}`), `fsm_console` and `fsm_central` (`ConfigureSessionCookie`). Old `{slug}.host` URLs redirect with 301 or 308 (`RedirectLegacyTenantUrls`, only while wildcard DNS points here). Root `/i/` and `/q/` links go to the right company (`LegacyLinkController`). Reserved first segments in `config/tenancy.reserved`. Subdomain mode is kept but not tested |

The sign-in check runs before the resolver, and the resolver runs before route binding, so models loaded from a URL are scoped by company.

### 4.2 Permission matrix versions

| Version | Date | Change |
|---|---|---|
| Spatie roles (first try) | 17 Oct (d3f15b4) | `PermissionSeeder`, `RoleSeeder` on Spatie tables. Replaced on 20 Oct |
| Draft 2 | 17 Oct signed, seeded from 20 Oct (ef88585) | Blueprint Appendix B, 42 keys, 7 standard roles. Signed by Kiran E (BA - PM) |
| Route gate | 19 Nov (2f62549) | `level:key` middleware (`EnsurePermissionLevel`). `PermissionLevel::canView`, `canChange` and `isFull`. `record_level` narrowed in `UserAdminScope` and `ServiceRequestAccess` |
| Version 3 | 20 Nov (814346c) | `sr.export` added (Company Admin and Operations Manager full). Migration `2026_11_27_100001_add_sr_export_permission`. 43 keys. Signed by the owner |

### 4.3 Time-zone fix (20 Nov, 814346c)

- **Problem:** a Carbon in a company zone was formatted by Eloquent without conversion, so times were saved shifted (CLAUDE.md "Time zones"). Maintenance arrival times were affected.
- **Fix:** `Models/Concerns/AppTimezoneDates` (brought in by `BelongsToTenant` and added to about 40 other models) converts every Carbon to the application zone before saving. `App\Support\AppTimezoneMySqlConnection` does the same for query bindings. `SlaClock` returns due times in the application zone.
- **Repair:** `times:fix-pm-eta` (needs `--confirm`, writes a backup, `--revert=`) corrects maintenance arrival times saved before the fix.

### 4.4 Emails, queue and message log (13 to 20 Nov)

1. **13 Nov (f7d62da):** `NotificationService::notify()` for staff in-app and email, events in `config/notifications.php`.
2. **19 Nov (84173d4):** preferences and digests: instant, hourly, daily or off for each event. `sr.assigned` and `sla.breached` are critical and never delayed.
3. **20 Nov (814346c):** `MessageLogger` and `message_logs` (ids only, never a token or code). A failed row is retried when it can be built again from ids.
4. **20 Nov (4d431eb):** WhatsApp paused, so every WhatsApp event goes by email instead. One shared layout (`emails/base`, `base-text`), `EmailContent` for all wording and the company brand, `ClientEventMail` for client events, `OneTimeCodeMail`, `EventMessages` as the one place that decides who gets what (called from the `ServiceRequest` created and updated listeners), a mute switch for bulk commands (`MUTED_COMMANDS`), the `/dev/emails` preview (local only), and queued sending through `Jobs/SendLoggedMail` (3 tries, retries after 1 and 5 minutes).
5. **26 Nov (d491e12):** `SendLoggedMail` builds links with the log row's company (`Tenancy::withUrlsFor`), needed for path mode.

### 4.5 Impersonation (20 Nov, 814346c; migration fixed 21 Nov, cfa5a28)

- Owner and support platform roles only. A reason of 10 to 255 characters, 30 minutes by default and 2 hours at most, one open session for each platform user.
- Hands off through `CentralLoginController::handoff`. `EnforceImpersonation` ends the session at expiry and blocks passwords, two-factor, user and role changes, invoice approve, void and send, payments, write-offs and exports.
- Start and end are written to the platform audit and to the company audit. Every company audit row during the session carries `impersonation_session_id`. `impersonation:expire` runs every minute.

### 4.6 Other structural changes

| Change | When | Detail |
|---|---|---|
| SLA clock | 20 Nov | One place for due times (`SlaClock`), business hours, holidays, holds, contract targets. `sla:check` every minute |
| Plan gate | 11 Nov | `EnsurePlanFeature`, `plans.features` JSON, keys added by migrations |
| Theme | 31 Oct, 17 Nov, 20 Nov | Company font and colour (59165fe), shared theme with dock (5f4d5e0), Sage default and company brand on public pages and emails (3e02ab0), platform console branding (0750fd8) |
| Migration file dates | 19 and 20 Nov | Migrations committed on 19 and 20 Nov carry file dates from 2026_11_21 to 2026_11_29, so they sort after the existing ones **(inferred: done on purpose)** |

---

## 5. Decisions register

### 5.1 Blueprint decisions (blueprint section 14)

These 118 decisions are recorded in `docs/specs/blueprint.md` section 14. The main ones:

| # | Date | Decision | Reason or note |
|---|---|---|---|
| 1 | v3.2 to v3.3 | No WhatsApp on Starter | Email, browser push and in-app are enough there |
| 3 | v3.3 | SLA clock starts at approval (Emergency at creation), pauses only for holds flagged to pause | Built 20 Nov |
| 4 | v3.3 | One base currency, other currencies from Release B | Built in B7 |
| 7 and 8 | v3.3 | A contract call is counted on approval. A manager chooses between overlapping contracts | Built in B2 |
| 15 | 17 Oct 2026 | Permission matrix Draft 2 signed off with no changes | Operations signs it off before seeding |
| 16 and 17 | v3.4 | Plan limits warn at 80 and 100 percent, never block. Proof photos are never refused | Built (`PlanLimitWarnings`) |
| 25 | v3.5 | Only the Company Admin adds staff. A Client Admin adds their own users | Built (`UserAdminScope`) |
| 29 | v3.7 | Technicians cannot raise requests until QR arrives | QR built in B1 |
| 34 | v3.7 | The message log is Release A, because the email fallback depends on it | Built 20 Nov |
| 43 to 56 | 17 Oct 2026 | SRL spec D1 to D14 | |
| 59 | 18 Oct 2026 | Plan split: WhatsApp, client portal, multi-currency, vendors and depot are Professional and above. Release C features are Enterprise | |
| 60 to 67 | 18 and 19 Oct 2026 | Subscription model: two ways to create a company, hosted checkout, Stripe, Tap or Razorpay by country, customers cannot upgrade or cancel themselves at launch, the buyer becomes the first admin | B9 |
| 68 to 90 | 19 Oct 2026 | TEN-ACC D1 to D23 (address rules, passwords, sessions, lockout, two-factor, roles, number prefixes) | |
| 91 to 94 | 22 Oct 2026 | Money stored with 3 decimals. Aiywah invoices are pro-forma or customer copies. No e-invoicing or accounting sync for now | |
| 95 to 98 | 22 Oct 2026 | Field View D1 to D25 | |
| 99 to 103 | 23 Oct 2026 | Notifications D1 to D24 | |
| 104 to 112 | 23 Oct 2026 | Quotes and invoices D1 to D25, client portal D1 to D22, feedback | |
| 113 to 118 | 23 Oct 2026 | Dashboards, limits and platform admin D1 to D22, impersonation rules | Built 20 Nov |

### 5.2 Release B spec decisions

Each module spec proposes 20 to 26 decisions (D1 to Dn) with a recommendation. The code follows the recommendations. None of the approval tables is signed. Owner calls that are recorded as decided inside the specs:

| Spec | Decision | Answer recorded |
|---|---|---|
| B3 FAB | Q1 plan limits | Starter notes only, Professional 10 templates, Enterprise unlimited. Recommended answers apply to every owner's call |
| B3 FAB D20 | Approval amount limit | Stored and shown, not applied (no amount exists when the mode runs) |
| B4 PMC D1 | Calendar only | Owner chose calendar only. Meter schedules are Release C |
| B4 PMC D2 / Q3 | Plan limit on schedules | None |
| B6 MVD Q4 | Plans | Follows blueprint section 6, no new limit |
| B8 RSP Q1 / D3 | PDF library | dompdf |
| B8 RSP Q2 / D12 | What "push" means | A browser notification while the app is open. Real Web Push is a follow-up |
| B8 RSP Q3 / D13 | Critical events | `sr.assigned` and `sla.breached` only |
| B8 RSP Q4 / D7 | Callback window | The company's reopen window |
| B2 CNT D10, CC-080 | Contract SLA hours | Contract targets follow the business-hours flag of the matched policy (owner's decision, CLAUDE.md) |
| B7 CUR D7, D10, D12, D14 | Payment rate, Release A rule change, aging bands, reminder schedule | Built as recommended. The approval columns are empty |

Where the code differs from a spec, the code wins (CLAUDE.md). One example: MVD D10 proposes "may log expenses" off by default for vendor technicians, while the code defaults it to on and sets it from the vendor's default on first assignment (CLAUDE.md "Multi-trade, vendors, depot").

### 5.3 Project and owner decisions

| Date | Decision | Reason | Source |
|---|---|---|---|
| Oct 2026 | Phase 1 split into Releases A, B and C | Exit gate for each release | Blueprint 5 |
| 24 Oct | Release B scope: 10 slices, 124 items, 6 waves | Dependencies (assets are the base) | Release-B-Overview |
| Nov 2026 | Release B order: B9 first with the gateway held to last, then B7, B3, B4, B6, B8, then the gaps in B1, B2 and B5 | Owner priority | Owner |
| Nov 2026 | One developer only. Quotes, invoices and payments are older code, changed only when a plan says so | The other developer had owned quotes and billing | Owner, CLAUDE.md |
| Nov 2026 | Razorpay chosen for plan fees and client invoice payments, then paused | The receiving business is registered in India | Owner. CLAUDE.md: "payment gateway on hold until last" |
| 19 Nov | Every change starts with a plan and file list, and waits for the owner's OK. Never invent fields, rules, messages or permissions. Code column names win over the blueprint | Spec fidelity | CLAUDE.md |
| 19 Nov | Spatie permission stays installed but unused. Never `hasRole()` | One signed matrix | CLAUDE.md |
| 20 Nov | Matrix version 3 adds `sr.export` | Blueprint 7.9a: only the Company Admin and Operations Manager export | Permission-Matrix-Versions |
| 20 Nov | WhatsApp paused. Every WhatsApp event goes by email to the same recipients | No verified Meta account yet **(inferred)** | Owner, CLAUDE.md |
| 20 Nov | Company screens: sage, mint and dark theme dock with each company's brand colour and font, on a white page background. Public pages and emails use the company colour (Sage `#5E8A3C` when none is set) | Branding | Owner, CLAUDE.md |
| Owner | Platform console stays yellow `#FFC61A` with one font and no dock | | Owner. **Differs from the code and CLAUDE.md**, which describe a mint console with a dock (0750fd8). QA found the drift. Fix pending |
| 21 Nov | Go live at `fsm.aiywah.com` | | Owner |
| 21 Nov | Reserved company addresses widened (owner's go-live list plus `platform`, `login`, `aiywah`) | Go-live | 7f62622 |
| 26 Nov | Switch to path tenancy. Keep subdomain mode in code, untested. Wildcard DNS not kept | Subdomain DNS removed | Owner, d491e12, CLAUDE.md |
| Nov 2026 | Tests run only on a database whose name ends in `_test` | RefreshDatabase drops every table | CLAUDE.md |
| Open | Role matrix questions R-3, R-4, R-6 and R-7 from the 24 Nov QA report | Waiting for the owner | Owner |

---

## 6. Security findings and fixes

### 6.1 Fixed (in git)

| Date | Finding | Fix | Commit |
|---|---|---|---|
| 22 Oct | No second factor | Optional two-factor for company users, mandatory for platform users, device list and revoke | a4766b7 |
| 7 Nov | Client roles could reach office screens **(inferred from the fix)** | `DenyClientRole` on every office group except `manage/users` | fbed9f5 |
| 19 Nov | Office routes outside sign-in, screens without a permission check, unscoped route binding, record-level holders not narrowed | Every office route behind sign-in and `level:`, scoped binders in `AppServiceProvider`, `UserAdminScope`, `ServiceRequestAccess`. Send-for-quote gated by `sr.approve`, mark-review by `sr.qc`. Guard tests `RouteAuthTest`, `ScreenPermissionsTest`, `ServiceRequestActionsTest`, `UserAdminScopeTest` | 2f62549 |
| 19 Nov | Billing data across companies | `BillingIsolationTest` | 2f62549 |
| 19 Nov | Vendor technicians while their vendor is suspended | `EnsureVendorActive` signs them out | eef1b2f |
| 20 Nov | Support access without limits | Audited impersonation with a reason, an expiry and blocked actions | 814346c |
| 20 Nov | Secrets in logs | `message_logs` holds ids only. Codes are never logged. Errors are cleaned | 814346c, 4d431eb |
| 20 Oct, 20 Nov | Demo data on a live server | `DatabaseSeeder` loads demo companies only in local, staging and testing (ef88585). `DemoBillingSeeder` refuses production (2f62549) | ef88585, 2f62549 |
| 21 Nov | Company addresses that clash with system names | Wider reserved list | 7f62622 |
| 21 Nov | Two-factor reset | Reset route with `throttle:6,1` | 7f62622 |
| 26 Nov | One host for every company in path mode, so sessions could cross companies | A session cookie for each company path, the console and the root. A signed-in user of another company is signed out. Tenancy and route tests updated | d491e12 |
| 26 Nov | Demo sign-in hints on the login pages (shown when `APP_ENV=local`) | Removed from the company and platform login pages | a50c294 |

### 6.2 24 Nov QA report: what git shows

The QA report (37 bugs: 2 critical, 8 high) and its 11 fix prompts are not in the repo, so the prompts cannot be matched one by one. Only two commits come after 24 Nov (d491e12 and a50c294, both 26 Nov), and the working tree is clean.

| QA item (owner) | In git? | Evidence |
|---|---|---|
| Login hints | Yes | a50c294 removes them (the owner lists this among the 21 Nov go-live fixes, but git shows it on 26 Nov) |
| Path tenancy and session isolation | Yes | d491e12 (it may belong to a prompt or be separate work **(inferred)**) |
| P-01 script injection | **Not found** | No commit after 24 Nov touches output escaping |
| Stored XSS in the shared confirm popup | **Not found, and the code is still open to it** | `resources/views/layouts/admin.blade.php` (around line 582) passes `form.dataset.confirmTitle` to SweetAlert's `title`, which SweetAlert renders as HTML. Many forms fill `data-confirm-title` with stored names (for example `admin/clients/form.blade.php:140`, `admin/expense-categories/index.blade.php:187`). Blade escapes the attribute, but `dataset` decodes it again **(inferred from reading the code)**. The success toast (`title: @json(session('success'))`) works the same way |
| Platform console theme drift (mint instead of yellow) | Not done | The console is still mint (0750fd8, CLAUDE.md) |
| Test speed | Not done | No change to the tests' setup after 24 Nov |
| `AuditLogger::verifyChain()` | Not done | Still documented as never passing (CLAUDE.md) |
| R-3, R-4, R-6, R-7 role matrix questions | Open | No matrix version after version 3 |

**Conclusion:** at most one or two of the 11 fix prompts can be tied to a commit (the login hints, and possibly the 26 Nov session work). If the P-01 and confirm-popup fixes were made, they are not committed in this repository.

### 6.3 Known and open (CLAUDE.md "Known issues")

- `AuditLogger::verifyChain()` never passes: it hashes `created_at` in a different format from the write. Nothing calls it.
- Undoing a write-off, the dispatch settings and staff user management are checked by the Company Admin role code, because no permission key exists for them.
- `mark-review` (office "Submit for review") skips the proof lock. It is a manager override.
- Route binding of company models relies on the model scope, which does nothing on the root address. Only platform and central routes live there.
- `.env.example` is missing, so the expected keys are documented only in section 8.3.
- 29 `{!! !!}` raw outputs in views. The ones checked are static markup, already-escaped text (`nl2br(e(...))`) or plain-text email parts. They are not all reviewed **(inferred)**.

---

## 7. Current status and pending work, in priority order

**Status on 28 Nov 2026:** live at `fsm.aiywah.com` in path mode since 26 Nov. Release A is done except offline work, prepare-my-day, Web Push and the API. Release B: B1 to B8 are built (B6 partly), without the API. B9 checkout is paused and B10 is not started. WhatsApp is paused (email instead).

This order is proposed from the evidence above **(inferred)**: open security first, then the QA list, then the tests, then the pending features.

1. **Security:** fix the stored XSS in the shared confirm popup and the success toast (send text, not HTML, to SweetAlert) and confirm the P-01 fix. Commit both. Review the remaining `{!! !!}` outputs.
2. **Finish and commit the 11 QA fix prompts** (24 Nov report, 2 critical and 8 high first). Record which prompt each commit closes.
3. **Platform console theme:** back to yellow `#FFC61A`, one font, no dock, and correct CLAUDE.md, which documents mint.
4. **Owner decisions:** R-3, R-4, R-6 and R-7. If the matrix changes, sign a version 4 in `Permission-Matrix-Versions.md`.
5. **Test speed:** the full suite takes about 39 minutes, about 3 seconds per test (owner). CLAUDE.md still says 212 tests in about 9 minutes. A grep finds about 770 test methods **(inferred)**.
6. **`AuditLogger::verifyChain()`:** use the same `created_at` format for the hash on write and on check.
7. **Spec sign-off:** fill in the approval tables of the B2, B3, B4, B6, B7, B8 and B9 specs. Add `docs/decisions.md` if the owner wants one register. Rename `Checkout-and-Billing (3).md`.
8. **Release A gaps:** offline event queue and prepare-my-day (Field View), real Web Push (VAPID), the REST API `/api/v1/` (also for every B slice), the signature-waiver code flow and the one-time field login.
9. **B6 leftovers:** depot screens in the Field View.
10. **B3:** decide how the approval amount limit should work, or drop it.
11. **B10 hardening:** acceptance scenarios 11 to 17, the pilot replay set, regression, security and load tests.
12. **B9 checkout and billing (Razorpay):** paused until last by decision.
13. **WhatsApp:** paused. It needs Aiywah's own verified Meta business account (blueprint open actions).
14. **Clean-up:** the unused `resources/views/admin/invoices/invoice.blade.php`, the stray `app/Models/ContractRequest.php`, and the unused `AIYWAH_PLATFORM_HOST` and `AIYWAH_ROOT_HOST` keys in the local `.env` (no code reads them **(inferred)**).

---

## 8. Operations

### 8.1 Deploy steps

From CLAUDE.md. The order and the cache commands are **(inferred)** standard Laravel practice. No deploy script is in the repo.

1. `git pull` on the server.
2. `composer install --no-dev --optimize-autoloader`. On Windows, a file lock in phpspreadsheet can break this: exclude the folder from Windows Defender and run it again.
3. `php artisan migrate --force`. Check `migrate:status`. The 2 Nov and 21 Nov "live migration" fixes show that migrations have failed on the server before.
4. `php artisan storage:link` (needed for images. On Windows it is a junction).
5. `php artisan config:cache`, `route:cache`, `view:cache` **(inferred)**.
6. Restart the queue worker (`php artisan queue:restart`) so it loads the new code.
7. Production settings: `APP_URL=https://<root host>` with no port, `TENANCY_MODE=path`, `APP_ENV=production`, `APP_DEBUG=false` **(inferred for the last two)**.
8. A new company is created by the queued `ProvisionCompany` job, so it waits until the worker runs.

### 8.2 Queue worker and cron

- **Queue:** `QUEUE_CONNECTION=database`. A worker must always run (for example `php artisan queue:work`, kept alive by a process manager **(inferred)**). Without it no email is delivered and no company is provisioned.
- **Cron:** `* * * * * php artisan schedule:run`.

| Command | Schedule (`routes/console.php`) | Acts at |
|---|---|---|
| `sla:check` | every minute, no overlap | SLA warnings and breaches |
| `impersonation:expire` | every minute | Ends expired support sessions |
| `contracts:daily` | hourly | 02:00 company time |
| `pm:daily` | hourly | 06:00 company time |
| `invoices:overdue-daily` | hourly | 09:00 company time |
| `summary:daily` | hourly | Each role's configured local time (default 07:00, Monday to Friday) |
| `digest:send` | hourly | Hourly and daily digests |
| `rates:fetch` | 00:30, 06:00, 12:00, 18:00 | Today's missing rates |
| `usage:refresh` | daily | Usage counters, plan limit warnings |

One-time commands: `sla:recalculate`, `times:fix-pm-eta --confirm`, `demo:remove-billing`.

### 8.3 `.env` key names (no values)

- **Set in the local `.env`:** `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`, `APP_LOCALE`, `APP_FALLBACK_LOCALE`, `APP_FAKER_LOCALE`, `APP_MAINTENANCE_DRIVER`, `BCRYPT_ROUNDS`, `LOG_CHANNEL`, `LOG_STACK`, `LOG_DEPRECATIONS_CHANNEL`, `LOG_LEVEL`, `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `SESSION_ENCRYPT`, `SESSION_PATH`, `SESSION_DRIVER`, `SESSION_DOMAIN`, `SESSION_SAME_SITE`, `SESSION_SECURE_COOKIE`, `SESSION_LIFETIME`, `BROADCAST_CONNECTION`, `FILESYSTEM_DISK`, `QUEUE_CONNECTION`, `CACHE_STORE`, `MEMCACHED_HOST`, `REDIS_CLIENT`, `REDIS_HOST`, `REDIS_PASSWORD`, `REDIS_PORT`, `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_USE_PATH_STYLE_ENDPOINT`, `VITE_APP_NAME`, `AIYWAH_PLATFORM_HOST`, `AIYWAH_ROOT_HOST`.
- **Read by the app's own config:** `TENANCY_MODE` (`config/tenancy.php`, default `path`), `RATES_PROVIDER` and `RATES_OPEN_ER_API_URL` (`config/rates.php`).
- **Tests (`phpunit.xml`):** `DB_DATABASE=fsm_saas_test`, `TENANCY_MODE=path`, `memory_limit` 1024M.
- **Local mail:** set `MAIL_MAILER=log` before running reminders or invoice emails.

### 8.4 Never do

From CLAUDE.md unless marked.

- Never change a file before the owner has seen the plan and the file list and said OK.
- Never invent fields, rules, messages or permissions. If the spec is silent, ask.
- Never change quotes, invoices or payments unless the plan says so.
- Never hardcode "service request", "client", "quote" and the other labels: use `term()`.
- Never use `hasRole()` (Spatie is not used for checks). Never trust `canChange` alone for `record_level`: narrow it in `UserAdminScope` or `ServiceRequestAccess`.
- Never add a screen without a `level:` gate or its own check.
- Never change the permission matrix without a new signed version in `Permission-Matrix-Versions.md`.
- Never write `activity_logs` directly (use `AuditLogger::log`). Never log passwords, codes or tokens.
- Never build company hosts or URLs by hand (use `TenantUrl` or `Tenancy`). Never check paths with `$request->is('technician*')`. Never use a reserved word as a company address.
- Never start an SLA clock with `addMinutes`: use `SlaClock::start()`.
- Never hardcode colours or fonts on company pages, and never yellow on public or portal pages.
- Never send WhatsApp (paused). Never send a client email with a secure link outside its Mailable.
- Never add a bulk command without adding it to `MUTED_COMMANDS`.
- Never run the tests on a database whose name does not end in `_test` (RefreshDatabase drops every table).
- Never run `DemoBillingSeeder` or the demo seeders in production (both refuse).
- Never commit `.env` (it is git-ignored) or other secrets **(inferred)**.
- Never use a route parameter named `{role}` for a plain string: it is bound to the Role model.
