# RDB: Role dashboards (requirements)

**Module requirements** | Not in the Release B register (new) | Based on Blueprint 7.9 and 7.9a, the permission matrix rows `dashboard.company` and `dashboard.team`, and the Reports-Summaries-Preferences spec (B8) | **Owner answers of December 2026 are recorded in section 2. Nothing is built. Building starts only after the owner signs section 12.**

Labels in this document use the default words (service request, client, contract, invoice, quote). In the product every renamed word goes through the `term()` helper.

## 1. Purpose and scope

Every user gets a home page with figures that suit the role, and each user sees only the data they may see. Today one company-wide page is shown to every office role, with no permission gate and no narrowing, while the Team Lead, Field Technician and client homes have almost no figures. This module adds one dashboard for each role family, one date range picker with company-time days, one set of figure definitions, a 60 second cache and the fixes for the known dashboard bugs.

**In scope**

- One shared range class, `DashboardRange` (RDB-01).
- A permission gate and record narrowing on `/dashboard` (RDB-02).
- The bug fixes of section 4 (RDB-03).
- Indexes and the 60 second cache (RDB-04).
- Company Admin and Operations Manager dashboards (RDB-05), Finance (RDB-06), Front Desk (RDB-07), Team Lead (RDB-08), Field Technician (RDB-09), Client (RDB-10).
- A company setting "Show SLA performance to clients" (RDB-11).
- The `dashboard:benchmark` command (RDB-12) and tests (RDB-13).

**Out of scope**

- A dashboard API. Not built, as for the other modules.
- Report builders where a user chooses figures. The cards are fixed.
- Scheduled dashboard email. The daily summary of B8 stays as it is.
- New permission keys. None are added.
- Follow-up dates on requests (the owner dropped "follow-ups due", D2).
- Utilisation for a single technician beyond what `Figures::utilisation` already does.
- A nightly summary table. It is added only if the benchmark fails (D12).

**Build in three phases, each stopping for screenshots (1280 px and 375 px, Light and Dark) and the owner's OK.**

- **Phase 1:** `DashboardRange`, the gate and narrowing, the bug fixes, the indexes, the cache, the Company Admin and Operations Manager dashboards, `dashboard:benchmark`.
- **Phase 2:** Finance and Front Desk.
- **Phase 3:** Team Lead, Field Technician and Client, and the company setting of D7.

**Sources.** Blueprint 7.9, 7.9a, 9.2, the matrix (`dashboard.company`, `dashboard.team`), the B8 spec, CLAUDE.md, and the code as it stood on December 15, 2026 (`Tenant/DashboardController`, `Reports/Figures`, `Billing/AgingReport`, `Billing/BaseCurrencyFigures`, `Permissions/ServiceRequestAccess`, `Reports/ReportAccess`, `Technician/JobsController`, `Technician/TeamController`, `Client/ClientAuthController`).

**Findings about today's code.** Each has a decision or a fix below.

1. `/dashboard` has no `level:` gate, and `ServiceRequestAccess::narrowVisible()` is never applied. Every office role sees company-wide figures.
2. The Open requests tile leaves out `pending`, but the by-status list and the "need action" line count it, so the page disagrees with itself.
3. The "Last 30 days" range runs from 30 days ago to the end of today, which is 31 calendar days, and the day count printed is 32.
4. The page uses the application time zone (`now()`), not the company's (`tenants.timezone`).
5. First-time fix and SLA % show 0% when nothing was completed. The rework count is taken by creation date while its denominator is taken by completion date.
6. "need action" is worked out only from requests created in the period, and the line reads "1 request need action".
7. Response time reads `tech_accepted_at`. Blueprint 7.9 and CLAUDE.md say first punch-in minus the SLA clock start, net of paused time. Review time is punch-out to QC, but blueprint 7.9 says approval minus creation.
8. SLA compliance leaves out open requests that are already breached (blueprint 7.9 includes them).
9. Times show the average only. Blueprint 7.9a says the median with the average beside it.
10. The custom range has no 366 day cap (blueprint 7.9a).
11. The page makes about 25 queries, none cached. Blueprint 7.9a says "worked out when opened and kept 60 seconds".
12. The Team Lead and Field Technician homes show job lists only. The client portal home shows five recent requests only.

## 2. Decisions

D1 to D9 are the owner's answers of December 2026 to the plan. D10 onward are the rules this spec adds from them.

| # | Decision | Answer |
|---|---|---|
| D1 | **Default range.** The office dashboards default to Last 30 days (blueprint 7.9a). The field and portal homes use the fixed windows of sections 7 to 10 and have no picker. | Yes (owner) |
| D2 | **Front Desk.** "Follow-ups due" is dropped (nothing in the code or spec defines it). The Front Desk shows "My open requests" instead. | Yes (owner) |
| D3 | **Front Desk scope.** "Today's calls" (blueprint 7.9a) is one company-wide count of the requests any front desk user raised today. Every list on the page is narrowed to the user's own requests. | Yes (owner) |
| D4 | **SLA denominator.** SLA % = met divided by (completed with a due time plus open requests already breached), as in blueprint 7.9. The numbers companies see today will change. | Yes (owner) |
| D5 | **Median.** Times show the median with the average beside it (blueprint 7.9a) on the Operations Manager's response and resolution tiles. Other cards keep a single average. | Yes (owner) |
| D6 | **Finance aging bands.** Not due, 1 to 30, 31 to 60, 61 to 90 and over 90 days overdue, the bands of `AgingReport::bandFor`. | Yes (owner) |
| D7 | **Client SLA figure.** A company setting "Show SLA performance to clients", off by default. The client's SLA figure shows only when it is on. | Added (owner) |
| D8 | **Plans.** The role dashboards are on every plan. The six B8 cards (RPT-03 to RPT-07) keep `reports_full`. | Yes (owner) |
| D9 | **This document is the spec.** The owner signs it before the build. | Yes (owner) |
| D10 | **Which dashboard a user gets** is decided by the permission, never by a role code: `dashboard.company` full or grantable gives the Company dashboard (Company Admin and Operations Manager), `dashboard.company` view only gives the Finance dashboard, `dashboard.team` record level gives the Team Lead page, `dashboard.team` view own gives the Technician page or the Front Desk page. A user with both company and team keys gets the company one. Client roles are sent to the portal. A user with none of the keys gets the existing 403 page. | Recommended: approve |
| D11 | **Two kinds of figure.** A **flow** figure counts events in the chosen range (created, completed, SLA met, rework). A **now** figure is the state at this moment and ignores the range (open requests, needs action, at risk, overdue invoices). Every card says "Now" or shows the range, so a reader always knows. | Recommended: approve |
| D12 | **Speed.** The target is a dashboard that loads in under 1 second for a company with 10,000 requests. `dashboard:benchmark` measures it. If it misses, the trend charts and the median times move to a nightly table `dashboard_daily_stats`. That table is a new decision and is not built now. | Recommended: approve |
| D13 | **Cache.** Each role's data is kept 60 seconds, keyed by company, user, role and range (blueprint 7.9a). The "Now" counts that sit beside action buttons are read live, never cached, so an action never shows a stale count. | Recommended: approve |
| D14 | **Excluded requests.** Every SLA figure leaves out master requests, requests without a clock, and requests with a hold that pauses the SLA, the same as `sla:check`. A reopened request is counted by its first completion. | Recommended: approve |
| D15 | **Empty state.** A figure whose denominator is 0 shows "No data yet" in the figure's place, with no percent sign. A count of 0 stays 0. A list with no rows shows its own words (section 3.4). | Recommended: approve |

## 3. Shared rules

### 3.1 Range (RDB-01)

`App\Services\Dashboard\DashboardRange` is the only place that turns a picker choice into dates.

- Choices: `today`, `last7`, `last30` (default), `thismonth`, `lastmonth`, `custom` (`start`, `end`).
- Days are **calendar days in the company's time zone** (`tenants.timezone`, default `Asia/Calcutta`), today included. `today` is 1 day, `last7` is today and the 6 days before it, `last30` is today and the 29 days before it. `thismonth` is the first of the month to today. `lastmonth` is the whole previous month.
- The day count printed on the page is the real number of days in the range (30 for `last30`).
- A custom range is at most 366 days. A longer range, a start after the end, an end in the future and a date that is not a date are corrected: the end is cut to today, a start after the end swaps, a range over 366 days is cut to 366 days ending at the end date, and a bad date falls back to `last30`. A short line under the picker says what was changed ("Showing 366 days, the most the picker allows.").
- The range gives UTC bounds for queries (start of the first day to the end of the last day, company time) and the date list for charts.
- The **previous period** for the up and down badges is the same number of days straight before the range.
- The picker lives in the page and posts `range`, `start` and `end` by GET, as today.

### 3.2 Open and the statuses

- **Open** = every status except `completed` and `cancelled`, so `pending` is included. The statuses are `pending`, `quoted`, `approved`, `assigned`, `in_progress`, `pending_review`, `awaiting_invoice`, `rework`.
- A master request is counted once through its trades, never twice. Figures that list requests leave masters out and count their trades (as the request list does).

### 3.3 Permission and narrowing

- The route gets `->middleware('level:dashboard.company')` or the team key as D10 describes, so a GET needs `canView`. The closure that today picks the portal for client roles stays.
- Each role builder narrows its own queries in one place, with `ServiceRequestAccess::narrowVisible()` for requests (Team Lead = their team, Field Technician = assigned to them, anyone else with `view_own` = raised by them) and `ReportAccess` for technician sets. The view never narrows.
- Money figures need `canView` on `payment.record`, `invoice.manage` or `invoice.approve` (the rule `BaseCurrencyFigures` already uses). Without it the money cards do not render and the page says nothing about them.
- A figure that needs a plan feature (`contracts`, `reports_full`) is left out of the page, not shown empty, when the plan lacks it.

### 3.4 Words

All words go through `term()` where a label is renamable.

| Case | Text |
|---|---|
| No data behind a figure | No data yet |
| Needs action, none | Nothing is waiting for action. |
| Needs action, one | 1 request needs action. |
| Needs action, more | {n} requests need action. |
| Empty list | Nothing to show. |
| A "Now" card | Now |
| A flow card | The range, for example "1 Dec to 30 Dec 2026" |
| Range corrected | Showing {n} days, the most the picker allows. |

The sentence "Nothing is waiting for action in this period." is replaced by the "Nothing is waiting for action." line, because the queue is a "Now" figure.

### 3.5 Design

The pages extend `layouts.admin` and use `layouts/_theme` tokens, so Light, Mint and Dark work. No colour or font is written in a view. Technician and Team Lead blocks use `technician/_design_system`. The portal uses `layouts/_public_brand`. Cards are white on a white page (UI rules).

Each figure is a "tile" with a label, a value, a one-line hint (its range or "Now"), an optional change badge and a link. One shared partial, `dashboard/_tile.blade.php`, draws it.

### 3.6 Cache and speed (RDB-04)

- `DashboardCache::remember($tenantId, $userId, $board, $rangeKey, $callback)`, 60 seconds.
- Group counts use one query for each figure family (the SLA by priority table drops from 10 queries to 1). Median times are worked out in PHP from the minute values of the range.
- Indexes added by one migration: `service_requests (tenant_id, created_at)`, `service_requests (tenant_id, completed_at)`, `service_requests (tenant_id, client_id, status)`. The invoice, payment and quote indexes are checked first; one is added only if `EXPLAIN` shows a scan on 10,000 rows.
- `dashboard:benchmark {--tenant=} {--requests=10000} {--keep}` creates a sample company with the given number of requests (and the invoices, quotes and payments the cards read), opens each role's board twice (cold, then cached), prints the time and the number of queries for each, and removes the sample unless `--keep`. It is not part of the test suite. It refuses to run unless `APP_ENV` is `local` or `testing`.

## 4. Fixes to today's page (RDB-03)

| # | Fix |
|---|---|
| F1 | Pending counts as open everywhere (3.2), so the tile, the by-status list and the needs-action line agree. |
| F2 | The range follows 3.1, so "Last 30 days" is 30 days and says so. |
| F3 | Day boundaries use the company time zone, in the query and in the printed dates. |
| F4 | Any percentage with no denominator shows "No data yet" (D15). This covers SLA %, first-time fix, rework rate and the change badges. |
| F5 | First-time fix = completed in the range with no rework, no QC rework and no reopen, divided by completed in the range. Numerator and denominator are the same population. `Figures::firstTimeFix` is the one worker. |
| F6 | The needs-action line follows 3.4 and counts "Now", not requests created in the range. |
| F7 | Response time = first punch-in minus the SLA clock start, net of paused minutes. Resolution time = QC pass minus the SLA clock start, net of paused minutes. Review time = approval minus creation (blueprint 7.9). |
| F8 | SLA % follows D4 and D14. |
| F9 | Custom range cap of 366 days (3.1). |
| F10 | The rating tile reads `client_star_rating` and `client_nps_score` (it is empty today because the controller sets them to null). NPS = percent promoters (9 to 10) minus percent detractors (0 to 6), on the requests completed in the range. |

## 5. Figure definitions

Every table gives, for each figure: the definition, the data source, the kind ("Now" or flow), the narrowing, the empty state and where it links. Company time and the range of 3.1 apply to every flow figure. The links are to existing pages, filtered by query string, as `service-requests.index` already supports (`status`, `contract_id`, `choice`, `client`); a filter that does not exist yet is added to the list with a test.

### 5.1 Company Admin and Operations Manager (RDB-05)

Permission: `dashboard.company` full. Narrowing: none (the whole company). Company Admin and Operations Manager see the same page. Four cards are for the Company Admin only (marked CA).

| Figure | Definition | Source | Kind | Empty | Click |
|---|---|---|---|---|---|
| Open requests by status | Count of open requests (3.2) for each status. | `service_requests` | Now | "Nothing to show." | Request list, `status=` |
| Needs action | Three counts and their sum: **to approve** (status `pending`, `contract_choice_pending` false), **contract choice** (status `pending`, `contract_choice_pending` true), **to review** (status `pending_review`). A count of 0 is hidden from the sentence; all 0 gives "Nothing is waiting for action." | `service_requests` | Now | Section 3.4 | Operations queue, request list `choice=1` |
| Unassigned jobs | Approved requests with no technician and no `parent_sr_id` master role. | `service_requests` | Now | 0 | Request list, `status=approved&unassigned=1` |
| SLA at risk | Open, not paused, with `sla_*_warned_at` set and the same target not yet breached, counted once per request. | `service_requests` | Now | 0 | Request list, `sla=risk` |
| SLA breached today | Open requests with a breach flag set whose due time falls inside today (company time). | `service_requests` | Now | 0 | Request list, `sla=breached` |
| SLA met, resolution | Completed in range with a due time and finished by it, divided by (completed in range with a due time plus open requests with `sla_resolution_breached`). D4, D14. | `service_requests` | Flow | No data yet | Request list, completed in range |
| SLA met, response | Requests with `first_punch_in_at` in range and on or before `sla_response_due_at`, divided by (those with a response due time plus open requests with `sla_response_breached`). | `service_requests` | Flow | No data yet | Request list |
| SLA met by priority | The resolution figure above for each priority, from one grouped query. | `service_requests` | Flow | No data yet per row | Request list, `priority=` |
| Created and completed | Requests created in range, requests completed in range (`COALESCE(completed_at, updated_at)`), each with its change badge against the previous period. A "still open" figure counts requests created in range that are open now. | `service_requests` | Flow | 0 | Request list |
| Trend | Created and completed per month (12 months) and per ISO week (12 weeks), in company time. Ignores the range. | `service_requests` | Flow | "Nothing to show." | None |
| First-time fix | F5. | `Figures::firstTimeFix` | Flow | No data yet | Request list, `rework=1` |
| Rework | Distinct requests that moved to `rework` in range (`sr_status_history.to_status = 'rework'`). | `sr_status_history` | Flow | 0 | Request list, `rework=1` |
| Response time and resolution time | F7. **Median with the average beside it** for both (D5). Response uses requests with `first_punch_in_at` in range, resolution uses requests completed in range with a QC pass. | `service_requests` | Flow | No data yet | Monthly SLA report |
| Feedback | Average `client_star_rating` of requests completed in range with a rating, the number of ratings, and NPS (F10). | `service_requests` | Flow | "No ratings yet" | Request list, `feedback=1` |
| Technician workload today | For each active technician: booked minutes today against `daily_capacity_minutes`, coloured by `dispatch_settings.workload_green_below` and `workload_amber_up_to` (`TechnicianSuggester::band`). | `service_requests`, `users`, `user_time_off` | Now | "Nothing to show." | Dispatch calendar |
| Technician utilisation | `Figures::utilisation`, as built (plan `reports_full`). | `Figures` | Flow | No data yet | Technician scorecard report |
| The other B8 cards | PM on time, PM against reactive, contract use, callbacks, vendor spend, as built (plan `reports_full`). | `Figures` | Flow | No data yet | As today |
| Invoiced and collected (CA) | **Invoiced** = base total of invoices not draft and not void, by issue date in range. **Collected** = base amount of payments with `received_at` in range. Both in the company's base currency. | `invoices`, `payments` (new method on `BaseCurrencyFigures`) | Flow | No data yet | Invoice list, payments ledger |
| Overdue invoice total (CA) | Base balance of invoices past their due date and the number of invoices (`AgingReport`). | `AgingReport` | Now | 0 | Aging page |
| Top clients (CA) | The 5 clients with the most requests created in range. | `service_requests`, `clients` | Flow | "Nothing to show." | Request list, `client=` |
| Contracts expiring in 90 days (CA) | Contracts with status `active` or `expiring_soon` and `end_date` from today to 90 days ahead (company time). Only with the `contracts` plan feature. | `contracts` | Now | 0 | Contracts list, expiring |
| Plan usage (CA) | Users, requests this month and storage against the plan's limits, with a bar. "No limit" for a plan without a number. | `usage` counters | Now | None | Usage page |

Money cards show only for a user who passes the money rule of 3.3. The Operations Manager sees the money cards only if the matrix gives them the permission today; the CA marking says which cards are meant for the Company Admin, and a personal override that grants the key shows them.

### 5.2 Finance (RDB-06)

Permission: `dashboard.company` view only. The page shows money and queues that Finance acts on, and nothing else.

| Figure | Definition | Source | Kind | Empty | Click |
|---|---|---|---|---|---|
| Invoices ready to send | Invoices with status `approved` that have not been sent. Count and base total. | `invoices` | Now | 0 | Invoice list, `status=approved` |
| Aging | Base balance of open invoices in Not due, 1 to 30, 31 to 60, 61 to 90 and over 90 days (D6), from `AgingReport`. | `AgingReport` | Now | 0 for every band | Aging page, by band |
| Collected this month | Base amount of payments with `received_at` between the first of the month and today (company time). | `payments` | Flow (month) | 0 | Payments ledger |
| Quotes waiting for the client | Quotes with status `sent`. Count and base total. | `quotes` | Now | 0 | Quote list, `status=sent` |
| Unpaid by currency | For each invoice currency: unpaid balance in that currency and its base equivalent at the invoice's locked rate, and a base total row. | `invoices`, `AgingReport` | Now | "Nothing to show." | Aging page |
| Expenses to approve | Expenses waiting for approval (`approval_status` pending; the exact value is confirmed at build time against the expense review page). Count. | `service_request_expenses` | Now | 0 | Expenses to review |

### 5.3 Front Desk (RDB-07)

Permission: `dashboard.team` view own. Every list is narrowed to requests the user raised (D3).

| Figure | Definition | Source | Kind | Empty | Click |
|---|---|---|---|---|---|
| Today's calls | Count of requests raised today (company time) by **any** user whose role is Front Desk. A single number, with no list. Blueprint 7.9a. | `service_requests` | Now (today) | 0 | None |
| New requests today | The user's own requests raised today. | `service_requests` | Now (today) | 0 | Request list, mine, today |
| My open requests | The user's own open requests (3.2), by status, and the five oldest. | `service_requests` | Now | "Nothing to show." | Request list, mine |
| Waiting for a client answer | The user's requests in status `quoted` whose quote has status `sent`. | `service_requests`, `quotes` | Now | 0 | Request list, `status=quoted` |
| Open requests by client | The 8 clients with the most of the user's open requests. | `service_requests` | Now | "Nothing to show." | Request list, `client=` |

### 5.4 Team Lead (RDB-08)

Permission: `dashboard.team` record level. Narrowing: the technicians of the Team Lead's team (`ServiceRequestAccess::narrowVisible` and `ReportAccess::technicianIds`). The page replaces the numbers strip of the Field View team home and keeps the crew list.

| Figure | Definition | Source | Kind | Empty | Click |
|---|---|---|---|---|---|
| Team open jobs | The team's jobs in `assigned`, `in_progress`, `rework` and `pending_review`, by status. | `service_requests` | Now | "Nothing to show." | Team requests |
| Team SLA at risk and breached | The SLA at risk and breached counts of 5.1, narrowed to the team. | `service_requests` | Now | 0 | Team requests |
| Check-in overrides waiting | `geofence_override_requests` with status pending on the team's requests. | `geofence_override_requests` | Now | 0 | Team overrides page |
| Jobs today for each member | For each team member: jobs with an ETA today (company time) and how many are done. | `service_requests` | Now (today) | "No active job" per member | Member's job list |
| Team SLA met | The resolution figure of 5.1 for the team's jobs, last 30 days. | `service_requests` | Flow | No data yet | Team requests |
| Team rework | The rework figure of 5.1 for the team, last 30 days. | `sr_status_history` | Flow | 0 | Team requests |

### 5.5 Field Technician (RDB-09)

Permission: `dashboard.team` view own. Narrowing: jobs assigned to the user (a master or another technician's trade is a 404 in the field app, as today). The figures sit above the job list on the Field View home.

| Figure | Definition | Source | Kind | Empty | Click |
|---|---|---|---|---|---|
| Today's jobs and next job | The jobs of today in the order already used. The **next job** is the job with the nearest future ETA among `assigned` and `rework`, or the job `in_progress`. | `service_requests` | Now (today) | "No jobs today." | The job |
| Completed this week | The user's jobs completed from Monday to now (company time). | `service_requests` | Flow (week) | 0 | My completed jobs |
| My on-time SLA | The resolution figure of 5.1 for the user's jobs, last 30 days. | `service_requests` | Flow | No jobs yet | My completed jobs |
| My feedback | Average `client_star_rating` of the user's completed jobs in the last 30 days, and the number of ratings. | `service_requests` | Flow | "No ratings yet" | My completed jobs |
| My expenses waiting | The user's `service_request_expenses` waiting for approval (same `approval_status` value as in 5.2, confirmed at build time). Count. Shown only when `users.may_log_expenses` is true. | `service_request_expenses` | Now | 0 | Expense list in the field app |

### 5.6 Client portal (RDB-10)

Permission: `dashboard.company` view own (client roles). Narrowing: the client's own company (`client_id`); a Client Viewer sees only the sites in their scope (as the portal pages do today).

| Figure | Definition | Source | Kind | Empty | Click |
|---|---|---|---|---|---|
| Open requests | The client's open requests (3.2). | `service_requests` | Now | 0 | Portal request list, open |
| Completed requests | The client's requests completed in the last 90 days. | `service_requests` | Flow | 0 | Portal request list, completed |
| Recent requests | The 5 latest, as today. | `service_requests` | Now | "No requests yet." (existing sentence) | The request |
| SLA performance | The resolution figure of 5.1 for the client's requests completed in the last 90 days. **Shown only when the company setting of D7 is on.** | `service_requests` | Flow | No data yet | None |
| Contract calls used | `calls_used_current_period` against `max_calls` for each of the client's active contracts. Client Admin only, plan feature `contracts` (as `portal.contracts.*` already is). | `contracts` | Now | Hidden when no contract | The contract page |
| Quotes waiting for your answer | The client's quotes with status `sent`. | `quotes` | Now | 0 | The quote |

## 6. Company setting (RDB-11)

- `tenant_settings.show_sla_to_clients` (boolean, default false).
- A switch "Show SLA performance to clients" on Company settings, changed by `settings.manage` full (the page's existing gate). Changes are audited with the existing company-settings audit row, with the key name only.
- With it off, the portal dashboard does not draw the SLA tile and the figure is not worked out.

## 7. Data

- **New table:** none. `dashboard_daily_stats` is held back (D12).
- **Migration 1:** the three indexes of 3.6 (and any index the `EXPLAIN` check shows is needed).
- **Migration 2:** `tenant_settings.show_sla_to_clients` (phase 3).
- **Reads:** `service_requests`, `sr_status_history`, `service_request_expenses`, `invoices`, `payments`, `quotes`, `contracts`, `geofence_override_requests`, `users`, `user_time_off`, `dispatch_settings`, `clients`, `tenants`, `tenant_settings`, `usage` counters.
- **Writes:** none, except the audit row for the setting.

## 8. Files (new and changed)

**New:** `app/Services/Dashboard/` (`DashboardRange`, `DashboardCache`, `CompanyBoard`, `OperationsBoard`, `FinanceBoard`, `FrontDeskBoard`, `TeamBoard`, `TechnicianBoard`, `ClientBoard`), `app/Console/Commands/DashboardBenchmark.php`, the indexes migration, the setting migration, `resources/views/dashboard/` (`_tile`, `_range`, one partial for each board), `tests/Feature/Dashboard/`.

**Changed:** `Tenant/DashboardController`, `routes/tenant.php` (gate), `tenant/dashboard.blade.php`, `Technician/JobsController::index` and its view, `Technician/TeamController::webTeamData` and its view, `Client/ClientAuthController::dashboard` and `client/dashboard.blade.php`, `Billing/BaseCurrencyFigures` (invoiced), `Reports/Figures` (F5), the Company settings page and controller (phase 3), the request list filters it does not yet have (`unassigned`, `sla`, `rework`, `feedback`, mine and today), `Security/ScreenPermissionsTest` and `RouteAuthTest`, `CLAUDE.md`.

## 9. Exact behaviour and messages

- A user with no dashboard key gets the existing 403 page.
- A signed-in client user who opens `/dashboard` is sent to the portal, as today.
- A figure never prints `NaN`, `INF` or a percent sign without a number.
- The picker never errors on bad input (3.1).
- Error codes: none new.

## 10. Acceptance tests

Tests live in `tests/Feature/Dashboard/`. The 10,000-request timing is **not** a test: it is `dashboard:benchmark` (RDB-12).

**10.1 Range (RDB-01, F2, F3, F9)**
- RDB-001: `last30` covers 30 calendar days and the page prints 30.
- RDB-002: `last7`, `today`, `thismonth`, `lastmonth` have the right first and last day.
- RDB-003: a request created at 23:30 company time and one at 00:30 the next day fall in different days, whatever the app zone is.
- RDB-004: a custom range over 366 days is cut to 366 and the notice shows; start after end swaps; a bad date falls back to `last30`; an end in the future is cut to today.
- RDB-005: the previous period has the same number of days straight before.

**10.2 Fixes (RDB-03)**
- RDB-006: Pending counts as open in the tile, the by-status list and the needs-action sentence (F1).
- RDB-007: no completed requests gives "No data yet" for SLA %, first-time fix and the badges, never 0% (F4).
- RDB-008: first-time fix counts only completed requests, so rework on a request created in the range but not completed does not lower it (F5).
- RDB-009: needs-action wording for 0, 1 and 2 (F6), and it ignores the range.
- RDB-010: response time uses first punch-in and paused minutes, not `tech_accepted_at` (F7).
- RDB-011: SLA % includes open breached requests in its denominator (F8), and excludes masters and paused requests.
- RDB-012: the rating tile shows the average and NPS when ratings exist (F10).

**10.3 Gate and narrowing (RDB-02)**
- RDB-013: every role reaches the dashboard its permission names (D10), and a user with no key gets 403.
- RDB-014: Front Desk sees only their own lists, and the today's-calls count includes other front desk users' requests (D3).
- RDB-015: Team Lead sees only their team; Technician only their jobs; Finance sees no operational lists.
- RDB-016: a client sees only their company; a Client Viewer only their sites.
- RDB-017: money cards are absent for a user without the money permission.
- RDB-018: another company's data never appears (two companies, same figures).

**10.4 Company and Operations Manager (RDB-05)**
- RDB-019 to RDB-030: each figure of 5.1 against hand-counted data, including its empty state and its link (one test for each figure).
- RDB-031: the Company Admin sees the four CA cards; the Operations Manager does not, unless a personal override gives the money key.
- RDB-032: a plan without `reports_full` leaves the B8 cards out; a plan without `contracts` leaves out the contracts card.

**10.5 Finance, Front Desk (RDB-06, RDB-07)**
- RDB-033 to RDB-038: each figure of 5.2 and 5.3, with empty states and links.
- RDB-039: aging bands match `AgingReport` for the same data; unpaid by currency adds up to the base total.

**10.6 Team Lead, Technician, Client (RDB-08 to RDB-11)**
- RDB-040 to RDB-050: each figure of 5.4, 5.5 and 5.6.
- RDB-051: the SLA tile is absent with the setting off and shows with it on.
- RDB-052: changing the setting needs `settings.manage` full and writes the audit row with the key name only.

**10.7 Cache and indexes (RDB-04)**
- RDB-053: a second load inside 60 seconds does not query again; after 61 seconds it does.
- RDB-054: the "Now" counts beside an action button are read live (approve a request, reload, the count drops).
- RDB-055: the indexes exist after migrating.

**10.8 Regression**
- `Security/ScreenPermissionsTest` and `Security/RouteAuthTest` pass with the gated route.
- The existing Reports tests pass (`Figures` is shared).

## 11. Visual check (owner, at the end of each phase)

For each phase I show screenshots at 1280 px and 375 px, in Light and in Dark, of every dashboard built in that phase, with data and with an empty company. The owner says OK before the next phase starts.

## 12. Review and approval

| Item | Name | Date | Answer |
|---|---|---|---|
| Checked against blueprint 7.9 and 7.9a and the matrix rows `dashboard.company` and `dashboard.team` | Project owner | | |
| Findings 1 to 12 of section 1 read | Project owner | | |
| D1 to D9 answered (done, December 2026) | Project owner | | Yes, as recorded in section 2 |
| D10 to D15 answered | Project owner | | |
| The figure definitions of section 5 are right | Project owner | | |
| Three phases, with a stop after each, accepted | Project owner | | |
| Developer confirms the module can be built without questions | | | |

## 13. Build notes

Written while building. They record how the spec was applied where it left room, so the owner can overrule any of them.

**Phase 1 (December 2026)**

1. **The route gate** is `DashboardAccess::boardFor()` in the controller, not `level:`. The `level:` middleware never lets `view_own` through, and Front Desk and Technician hold `view_own` on `dashboard.team`. A user with no key still gets 403 (section 9).
2. **The "CA" cards of 5.1 are five, not four:** invoiced and collected, overdue invoice total, top clients, contracts expiring and plan usage. The three money cards are shown to a user with full `invoice.manage` or `payment.record` (the Company Admin, or anyone given it by a personal override). The other three are shown to the Company Admin role, because no permission key exists for them (the same exception CLAUDE.md lists for other role-code checks). **The Operations Manager therefore no longer sees the money strip on the company dashboard** (it held view on invoices only). The earlier test that expected it was changed.
3. **To approve** (5.1, "Needs action") counts `pending` requests that are not waiting for a quote (`quote_requested_at` empty) and not waiting for a contract choice, the same rule as the Operations queue.
4. **The needs-action sentence uses the company's own word** for a request (`term('service_request')`), so with the default words it reads "1 service request needs action."
5. **Completed means `completed_at`** (not `updated_at`) in every new figure, which is what the new index serves. A completed request with no `completed_at` is not counted; the code paths that complete a request all set it.
6. **Review time** (creation to approval) is read from the first move to Approved in `sr_status_history`, because `service_requests` has no approval time column. A request with no such history row is left out.
7. **Finance and Front Desk in phase 1.** Finance shows the money strip only (the existing three figures). Front Desk shows today's calls, new requests today and my open requests with the five oldest. Phase 2 builds the rest of both.
8. **Team Lead and Technician** are sent to the Field View home in phase 1 (their dashboards are phase 3). A field user could not reach `/dashboard` before either.
9. **Request list filters added:** `unassigned`, `sla` (`risk`, `breached`, `breached_today`), `rework` (with `rework_from` and `rework_to`), `feedback`, `mine`, `today`, `created_from`, `created_to`, `completed_from`, `completed_to`. The existing `client_id` is used for "client". Dates are company-time days; a bad date is ignored.
10. **Indexes.** Besides the three of 3.6, `service_requests (tenant_id, first_punch_in_at)` serves the response figures. The created and completed indexes carry `status` and `deleted_at` so the counts by date are answered from the index alone.
11. **Shared cache.** The B8 figures are kept 60 seconds for the whole company and range, not for each user, because they are the same for everyone.
12. **Change badges** for percentages show points ("3.5 pts"), for counts and times a percent, and are left out when either period has nothing to compare.
