# Asset QR reporting by clients (Part A) — spec for signature

Status: SIGNED 16 Dec 2026 (Swalih), with the addition and answers of section 3 (D14 to D17). Part A is built. Part B (public report without sign-in) is deferred (section 14).
Related: blueprint 7.2 and 11, register AST-05, AST-07, AST-08, `docs/specs/Release-B-Overview.md` section 3.1, CLAUDE.md ("Permissions and plans", "Emails and event messages").

## 1. Purpose and scope

A signed-in client user scans an asset's QR label and gets a "Report a problem" form with client, site and asset fixed from the asset. It creates a Pending service request with the new source "Client QR", which then follows the normal approval.

In scope: the QR landing for clients, the sign-in return, the form, one shared request-creation service used by this form and by the portal's normal "Raise request" form, the `client_qr` source, one notification event, the role-code fixes the owner asked for (section 12), tests.
Out of scope: Part B, the API, any change to staff, technician or Field View QR behaviour, new permission keys, new columns.

**Scan-to-raise today, and what Part A adds (owner's addition, D14).** A request can already be raised from an asset QR scan by two roles:
- a **Technician**, in the Field View scan screen (AST-08): only while punched in on a job (assigned to them, In Progress), only for an asset at that job's site, never a decommissioned asset (`Technician/ScanController`);
- a **Team Lead**, from the "Raise a request" button of the QR landing page (the asset fills client, site, category and asset in the request form), or the same scan screen under the same rules (`Technician/TeamController`).

Part A adds the **client** (Client Admin, Client User, Client Viewer) as the third role. The three paths feel the same: scan, a pre-filled form with the asset fixed, then the request. Their checks differ because the people differ (a technician must be punched in at the same site; a client must own the asset and, for a viewer, the site), but all three create the request through the one shared service of section 8.

## 2. What happens today (facts, from the code)

| Who scans | Result |
|---|---|
| Nobody signed in | 302 to the company's staff `/login` page; the scanned address is kept. Nothing about the asset is shown. Real and unknown hashes behave the same. |
| Signed-in client | 403 (`QrController`, deliberate). |
| Signed-in office user | The asset landing page (needs `asset.view` and the `assets_full` plan feature). |

The label holds `{company address}/q/{40-character qr_hash}` (route `public.quote.show`, `QrController@resolve`, `throttle:30,1`). The blueprint and the register never mention a client scanning an asset. AST-05 says the QR works for signed-in users of that company, which Part A respects: the client signs in first.

## 3. Decisions (signed answers of the owner)

| # | Decision |
|---|---|
| D1 | This spec covers Part A only. Part B is recorded in section 14 as a later option. |
| D2 | Client Admin, Client User and Client Viewer may report from a scan. A Client Viewer only for assets at the sites in their `site_scope_json`. |
| D3 | A signed-out visitor sees a neutral "Sign in to continue" page with two buttons (staff and client), not a direct redirect. |
| D4 | The client's `asset_visibility_enabled` flag is not required. The form shows only name, code, site and place in the site. |
| D5 | The category is fixed from the asset (no picker is needed: every asset has a category). |
| D6 | If the asset already has an open request, it is shown and the client must confirm before creating another. |
| D7 | Notification goes to every active Operations Manager and to the request's Team Lead (when one is set). Not the Company Admin. Texts in section 10. |
| D8 | One new source value, `client_qr`. No `public_qr`, no new columns. |
| D9 to D11 | Deferred with Part B. |
| D12 | (a) Fix every role code that does not match a real role code (section 12). (b) The portal's normal raise form uses the same creation service (section 8). |
| D13 | The older `AssetsTest` guest assertion is updated, because the guest page is no longer a redirect to `/login`. The client assertion changes too (a redirect to the form instead of a 403). |
| D14 | (Owner's addition.) Section 1 records that Technicians (punched in, same site) and Team Leads can already raise from a scan, and the client is the third role. The Team Lead and Technician paths are checked and **moved onto the shared creation service** (section 8). |
| D15 | Cancel and edit of a pending request stay Client Admin only. |
| D16 | The five display-name checks in `layouts/admin.blade.php` become role-code checks. A Known issues line in CLAUDE.md says they should become permission checks. |
| D17 | An auto-approved portal request sends the normal `sr.approved` email. `Contract::baseRoleOf()` is fixed, starting with a failing test (section 12). |

## 4. The flow

1. A visitor opens `/{slug}/q/{hash}` (unchanged address, labels already printed stay valid).
2. `QrController` still tries quote tokens first. For anything else:
   - Not signed in: show the "Sign in to continue" page (section 6). The scanned address is stored for the staff button.
   - Signed in as a client role (`client_user`, `client_admin`, `client_viewer`): redirect to `portal.qr.report`.
   - Signed in as any other role: exactly as today.
3. `portal.qr.report` runs the checks of section 6 and shows the form (section 7), or a refusal.
4. Send creates the request (section 8) and the client lands on `portal.requests.show` with "Request raised — SR-…" (the portal's existing wording).

## 5. Routes

| Route | Name | Notes |
|---|---|---|
| `GET /q/{token}` | `public.quote.show` | Existing. Throttle stays 30 a minute. |
| `GET /portal/report/{token}` | `portal.qr.report` | New, inside the existing `auth` + `portal.` group. |
| `POST /portal/report/{token}` | `portal.qr.report.store` | New, same group. |

`{token}` is a plain string (never a bound model). No new public route, no new reserved word. `Security/RouteAuthTest` must still pass without a change to its public list.

## 6. Checks and refusals, in this order

| # | Check | Result |
|---|---|---|
| 1 | Company plan has `assets_full` | The existing "not in your plan" page (403). |
| 2 | Portal plan gate (Professional and above, the existing `guardPlan`) | 403 as today. |
| 3 | Asset found by hash, in the user's company, not deleted | Otherwise the "Not available" page (404). Another company's code is this case. |
| 4 | Asset's client is the user's client | Otherwise the same "Not available" page. |
| 5 | Client Viewer: the asset's site is in `site_scope_json` | Otherwise the same "Not available" page. |
| 6 | Asset is not decommissioned | The decommissioned page, no form. |
| 7 | At most 30 requests a day for the client company (the portal's existing limit, same 422 message) | Refused on send. |

Messages (new, for approval):
- Signed-out page: heading **Sign in to continue**; line **Sign in to report a problem with this equipment.**; buttons **Staff sign in** and **Client sign in**. It shows no asset and no company details.
- "Not available" page: title **Not available**; line **This code isn't available to your account.**
- Decommissioned page: **This asset is no longer in service, so a problem can't be reported for it. Please contact {company name}.**

## 7. The form "Report a problem"

| Field | Rule |
|---|---|
| Client, site, asset (name, code, place in the site) | Shown, fixed, taken from the asset. Not posted by the form. |
| Category | The asset's category, fixed. (D5 allowed a picker for an asset with no category, but an asset's category is a required column, so every asset has one and no picker is built.) |
| Description | Required, 3 to 2000 characters. Message: **Please describe the issue.** (the portal's own). |
| Photos | Optional, up to 10, images, 10 MB each (as the portal form). |
| Priority | Not shown. Always Medium. |
| Open request notice | If the asset has an open request (status not completed or cancelled, not a trade of a master), list up to 3: **A problem was already reported for this asset and is still open: {sr_number}, {status}.** with a link each, and a checkbox **Yes, this is a different problem.** Required when the notice shows. Message: **Please confirm this is a different problem, or open the existing request.** |
| Form token | One use, to stop a double send (the scan screen already does this). |

Button: **Send report**.

## 8. Creation: one shared service

New `Services/Requests/RequestCreator` (named `ClientRequestCreator` in the draft; it serves three roles, so the name is shorter). Three callers use it: the client forms (`ClientQrReportController::store` and `ClientPortalController::raiseStore`), the technician scan (`Technician/ScanController::store`) and the team lead form (`Technician/TeamController::storeRequest`). The caller does its own who-may checks first. In one transaction the service:

1. checks the 30-a-day limit when the caller asks for it (the client forms; the existing 422 message);
2. creates the request: tenant, number, client, site, category, `primary_asset_id` (when an asset is given), priority, title, description, source, status `pending`, `created_by_user_id` = the actor, `coverage_type` out_of_coverage, `invoice_mandatory` from the category, `proof_rules_snapshot` (the category's rules, including `require_per_asset_checklist`), and the Team Lead the caller names (an id, or "the Team Lead who covers the category");
3. writes the first status-history row;
4. `SlaClock::startAtCreation` (starts only for Emergency or an already approved request, so a Medium client request has no clock until approval);
5. `Checklists::bind` (asset-aware when an asset is given);
6. `ContractCoverage::onCreated`;
7. after commit: `ApprovalModes::onCreated`, then the photos (kind `sr_attachment`, same storage as today).

| Caller | Source | Priority and title | Team Lead |
|---|---|---|---|
| Client "Report a problem" | `client_qr` | Medium; "{asset name} — {site}" | the one covering the category |
| Client "Raise a request" (portal) | `client_portal` | Medium; "{category} — {site}" (unchanged) | the one covering the category |
| Technician scan | `qr_scan` | as typed | the technician's own Team Lead |
| Team Lead form | `qr_scan` from a QR page, else `front_desk` | as typed | the Team Lead who raises it |

**What stays the same on the normal portal form (D12b):** fields (site, category, description, photos), Client Admin only, the 30-a-day limit and message, priority Medium, source `client_portal`, the redirect and the "Request raised — SR-…" message.
**What changes for the three older paths:** each now also gets the checklist of its category or asset, contract coverage and the approval modes, as the office form already did. So an automatic mode can approve a portal, scan or team lead request at once; for a portal request the client then gets the existing `sr.approved` email (D17). The portal request also gets a Team Lead and a status-history row. The technician scan's `qr.scan_request` message and the double-tap token are unchanged.

`ClientPortalController::cancel` and `update` stay Client Admin only (D15). A Client User or Viewer who reported from a scan can see the request but not cancel or edit it.

## 9. Sign-in return for clients

- The "Client sign in" button opens `client.sign-in` with a hidden `next` value `/q/{hash}`.
- `next` is accepted only if it matches `^/q/[0-9a-f]{40}$`. Anything else is ignored.
- `requestLink` puts `?next=` on the emailed link. `verifyLink` signs in, then (if `next` is valid) redirects to the company's `/q/{hash}`, which sends the client to the form. Without `next`, the existing "intended" or `portal.dashboard` rule applies. The emailed link may be opened in another browser, which is why the value travels in the link and not only in the session.
- The staff button goes to `login`; the scanned address is kept in the session as today.
- The link's token, expiry and one-use rules do not change. `next` is never stored, logged or shown.

## 10. Notification and audit

Event `qr.client_report` (config/notifications.php), in-app and email under each person's preferences.
- Title: **{client} reported a problem on {asset_name}: {sr_number}**
- Body: **{site}. Reported from the asset's QR code. Waiting for approval.**
- Recipients: every active Operations Manager, plus the request's Team Lead when set. The link opens the office request. The client's contact still gets the existing `sr.created` email (one message, not two).
- Audit: `AuditLogger::log('service_requests.qr_reported', …)` with tenant, request id, asset id, user id.
- A request from the normal portal form sends no `qr.client_report`.

## 11. The `client_qr` source

A migration adds `client_qr` to the `service_requests.source` enum (MySQL `ALTER … MODIFY`). Its `down` refuses to run while any row uses the value. Everywhere the source is shown it reads **Client QR**. The build lists each place. Reports that count `source != pm_auto` as reactive are not affected.

## 12. Role-code fixes (D12a)

I searched `app`, `resources`, `routes`, `config`, `database` and `tests` for role codes. The real codes are `company_admin`, `operations_manager`, `team_lead`, `field_technician`, `front_desk`, `finance`, `client_user`, `client_admin`, `client_viewer` (`PermissionMatrix`, `SeedStandardRoles`). Every `usersWithRole(...)` call (16) and every `role->code` comparison uses a real code except these:

| # | Where | Found | Fix and effect |
|---|---|---|---|
| 1 | `Technician/ScanController.php:176` | `usersWithRole('ops_manager')` | `operations_manager`. Today no Operations Manager is told when a technician raises a request from a scan. |
| 2 | `Models/Contract.php:20` | `MONEY_ROLES` holds `'ops_manager'` | `operations_manager`. |
| 3 | `Models/Contract.php:257-263` | `baseRoleOf()` reads `roles.base_role`, a column the `roles` table does not have (it has `code` and `based_on_code`). The error is swallowed and returns null, so `canSeeMoney()` is false for everyone. From the code, contract value, payment terms and files are hidden from the Company Admin, Operations Manager and Finance. | Read `code` for a standard role and `based_on_code` for a custom role. After the fix those three roles see the money fields, as the Contracts spec says. I could not run it yet: the build starts with a failing test that proves it. |
| 4 | `Services/Notifications/NotificationService.php:100` | Comment example `'ops_manager'` | Comment text only. |
| 5 | `layouts/admin.blade.php` lines 263, 299, 312, 330, 480 | Menu items shown by the role's display name (`'Company Admin'`, `'Finance'`) | Compared by code (`company_admin`, `finance`) — D16. The same people see the same items. CLAUDE.md gets a Known issues line: these should become permission checks. |

Not mismatches: test method names that say "ops_manager" in words (`SlaMonitorTest`); the platform roles `owner`, `support`, `finance` (a separate list); the board names in `DashboardAccess`.

A guard test (`RoleCodeGuardTest`) prevents this from coming back: it reads every literal passed to `usersWithRole(`, every `role->code` comparison, `MONEY_ROLES` and every `whereIn('code', …)`, fails on a code that is not in the list above, and fails on any menu decision made on `role->name`.

**Contract money proof (D17):** `tests/Feature/Contracts/ContractMoneyAccessTest` was written and run first. Before the fix, 2 of its 3 tests failed (the three money roles could not see contract money, and neither could a custom role based on Finance). After the fix all pass.

## 13. Tests, files, migrations

Tests (new): `tests/Feature/Assets/ClientQrReportTest.php`, `tests/Feature/Requests/RequestCreatorTest.php` (portal form, team lead form, technician scan), `tests/Feature/Contracts/ContractMoneyAccessTest.php`, `tests/Feature/Security/RoleCodeGuardTest.php`, plus changes below.
- Guest sees the chooser (no asset or company detail in the HTML); unknown and real hashes give the same page.
- Client Admin, Client User and Viewer reach the form; a Viewer outside the site scope, another client's asset, another company's code: all "Not available"; decommissioned: the decommissioned page; Starter plan: plan page.
- Created request: Pending, source `client_qr`, client, site, asset, category, Medium, creator, Team Lead, checklist bound, coverage run, no SLA clock, one `sr.created` email.
- Automatic approval modes apply to a QR report and to the portal's normal form.
- Open-request notice: the confirmation is required; with it, the second request is created.
- Daily limit of 30; double send refused.
- `next`: a valid value returns the client to the form; a bad value (another path, an external address) is ignored.
- `qr.client_report` goes to every Operations Manager and the Team Lead, with the text of section 10, and not to the Company Admin.
- The normal portal form keeps its fields and message and now binds checklist, coverage and approval.
- Fixes: a technician scan notifies the Operations Manager; `canSeeMoney` is true for Company Admin, Operations Manager, Finance (standard and a custom role based on Finance) and false for the others and for clients.
- Changed older tests: `AssetsTest` guest case expects the chooser, and the client case expects a redirect to the form (D13).
- Run with the new tests: `tests/Feature/Assets`, `Contracts`, `Security`, `Tenancy`, `Dashboard`, `Requests`.

Files created: this spec; `Client/ClientQrReportController`; `Services/Requests/RequestCreator`; views `client/qr/report`, `client/qr/notice` (not available, decommissioned, plan), `public/qr/sign-in-choice`; the `client_qr` migration; the three test files.
Files changed: `QrController`; `ClientPortalController` (raiseStore only); `Technician/TeamController` and `Technician/ScanController` (create through the service); `ClientAuthController` and the sign-in view and `ClientSignInLinkMail` (`next`); `routes/tenant.php`; `config/notifications.php`; `ServiceRequest` (source labels); the places that show the source; `Technician/ScanController`; `Models/Contract`; `NotificationService` (comment); `layouts/admin.blade.php` (if confirmed); `tests/Feature/Assets/AssetsTest.php`; `CLAUDE.md` status.
Migrations: one (the enum). No new tables or columns.

## 14. Part B — deferred, recorded as a later option

An optional public fault report (no sign-in) was proposed: a company setting off by default, a short form (name, phone, description, one photo), an "unverified" Pending request, rate limits, a honeypot, and no asset or company detail beyond the asset's name. It needs new fields and an amendment of AST-05 and blueprint section 11 ("QR codes grant nothing without a signed-in session"). It gets its own spec and signature. Decisions D9 to D11 (unverified rules, numbers, photo storage) are open until then.

## 15. Confirmed at signing

All three confirmed by the owner (D15, D16, D17): cancel and edit stay Client Admin only; the display-name checks become code checks; an auto-approved portal request sends `sr.approved`.

## 16. Signature

Section signed: Swalih, 16 Dec 2026.

## 17. Build notes

1. The source "Client QR" is not shown anywhere in the office today (no screen prints a request's source), so no label was added. The `qr.client_report` message says where the request came from.
2. The signed-out page keeps the company's colour (the same CSS variables as the portal) but prints no company or asset text.
3. A staff user who opens `/portal/report/{token}` gets a 403; a client who opens `/q/{token}` goes to the form.
4. `session('url.intended')` is set for a signed-out visitor, so a client who signs in from the same browser returns to the form even without the `next` value.
5. The refusal pages (not available, decommissioned, plan) share one view, `client/qr/notice`.
