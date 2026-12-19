# Client Portal: requirements

Written for: whoever designs or restyles the client portal (mockup or code).
Sources: blueprint section 7.7b (approved October 23, 2026), blueprint sections 4, 6 and 9, `Role-Dashboards.md` 5.6 and 6, `Asset-QR-Reporting.md`, `Contracts-and-Coverage.md`, `CLAUDE.md`, and the routes and controllers as they stand today.
The separate "Client portal spec" with decisions D1 to D22 (blueprint decision 110) is **not in this repository**, so anything only that spec could say is marked **Open**. Do not invent it: ask the owner.

The portal is already built in code (`Client/ClientAuthController`, `ClientPortalController`, `ClientContractsController`, `ClientQrReportController`, views in `resources/views/client/`). This file is the requirement list for a new design of it, and for checking the code against the rules.

---

## 1. Who and where

| Item | Rule |
|---|---|
| Users | Client users of a company: **Client Admin** (`client_admin`), **Client User** (`client_user`), **Client Viewer** (`client_viewer`). Staff never use the portal. |
| Plan | Professional and Enterprise only. **Starter has no portal and no client sign-in**; Starter clients get emails and secure links (quote answer, feedback). Feature keys: `portal_basic` (sign-in, view and raise requests), `portal_full` (quotes, invoices, SLA, documents), `client_links` (secure links, every plan). |
| Address | `/{company}/client/sign-in` (path mode). Signed-in home: `/{company}/portal`. Local: `http://localhost:8000/skyline/portal`. |
| Scope | A **Client Admin** sees the whole client company. A **Client Viewer** sees only the sites in their scope. Every list, count, detail, file and download is limited by scope; a record outside it behaves as **not found (404)**, never "forbidden". |
| Branding | The company's logo, name, colour and font (`EmailContent::brand`, `layouts/_public_brand`). Default colour Sage #5E8A3C. "Powered by aiywah" in the footer. Page background white, cards white, no hardcoded yellow. |
| Words | Use `term()` for service request, client, quote, contract, invoice, asset. Companies rename these. |

## 2. Sign-in (no password)

- Client users **never use a password**. They enter their email and get a **sign-in link** by email.
- Pages: sign-in (email field), "check your email" (sent), link error (expired or used), and the link itself.
- One generic message for an unknown email, so it never reveals whether an email exists.
- Limits in code: 3 link requests per email and 20 per IP per hour. A link expires and works once.
- Return address: only `?next=/q/{40 hex}` (an asset QR label) is accepted as a return address.
- The sign-in page uses the shared auth layout (`layouts/auth-split`): company logo, name and colour, "Powered by aiywah", light and dark by system setting.
- Sign out: `portal.sign-out`.

## 3. Pages and what each shows

Menu (plan and role decide what appears): Dashboard, Requests, Quotes, Invoices, Maintenance, Contracts, Sign out. Phone: bottom bar with the four most used and "More".

### 3.1 Dashboard (`/portal`)
Figures (Role-Dashboards 5.6; the permission is `dashboard.company` view own):
| Figure | Rule |
|---|---|
| Open requests | The client's open requests. Click opens the list filtered to open. |
| Completed requests | Completed in the last 90 days. |
| Recent requests | The 5 latest. Empty text: "No requests yet." |
| SLA performance | Resolution figure for requests completed in 90 days. **Shown only when the company setting `show_sla_to_clients` is on** (default off). |
| Contract calls used | `calls_used_current_period` against `max_calls` for each active contract. **Client Admin only**, plan feature `contracts`; hidden when no contract. |
| Quotes waiting for your answer | Quotes with status `sent`. |
Plus a "Raise a request" button for a Client Admin (and the Client User where the role allows it, see section 5).

### 3.2 Requests
- **List** (`portal.requests.index`): number, title, site, status, date. Lists show 25 rows a page. Filter by status and search.
- **Raise** (`portal.requests.raise`), see section 4.
- **Detail** (`portal.requests.show`): status timeline, site, category, description, photos the client sent, the technician's visit time, completion certificate download (`portal.requests.certificate`, plan `reports_full`), a rating box (Client Admin), and cancel or edit while Pending.
- **Title** is built by the system from the category and site, because the client does not type one.

### 3.3 Quotes (`portal_full`)
- List and detail of **sent** quotes: line items, tax, discount, validity date, terms, total in the quote's currency.
- **Accept** or **Reject** (reject reason optional, up to 500 characters). Only while status is `sent`; otherwise "This quote can no longer be accepted/rejected."
- The response stores name, time and IP. Revising a sent quote creates a new version; the old one shows as superseded.

### 3.4 Invoices (`portal_full`)
- Only **sent** invoices (never drafts), with number, dates, lines, total, balance, the company's **bank details** and the **PDF** download. **No payment button** in Release A.
- Base currency lines and the rate show on the client copy only when the company's document title is "Tax Invoice".

### 3.5 Maintenance (`pm_time`)
- Calendar or list of the client's scheduled maintenance visits (read only).

### 3.6 Contracts (Client Admin only, plan `contracts`)
- Own contract list and detail: name, dates, status, call allowance and use. **Never shown:** value, terms, notes, documents. Draft and cancelled contracts are hidden.
- Route parameter is `{clientContract}` (the office binder `{contract}` is a different thing).

### 3.7 Asset QR report (`/q/{hash}`, `portal.qr.report`)
- A signed-in client scans an asset label and reports a problem. Rules in `Asset-QR-Reporting.md`: the asset must be the client's own, in the Viewer's site scope, and not decommissioned; **every refusal looks the same**. A signed-out visitor sees one neutral "Sign in to continue" page with no asset or company text.

## 4. Raising a request

- Who: **Client Admin** (and Client User per the matrix). A **Viewer reads only**.
- Fields: site (only the client's sites, and only in scope), category, description (3 to 2000 characters), up to **10 photos** (images, 10 MB each). Priority is **Medium** and cannot be chosen.
- Limit: at most **30 requests a day for each client company**. Over the limit shows a plain message.
- Created through the shared `RequestCreator` (limit, status history, SLA, checklist, contract coverage, approval modes, photos). Source `client_portal` (or `client_qr`). Status starts **Pending**.
- Cancel or edit: only the **Client Admin**, only while Pending, only a request they raised. The Operations Manager gets an in-app item on a cancel; the client gets no message.

## 5. Roles at a glance

| Action | Client Admin | Client User | Client Viewer |
|---|---|---|---|
| See own company's requests | Yes | Per scope | Only own sites |
| Raise a request / QR report | Yes | Yes | No |
| Edit or cancel a Pending request they raised | Yes | No | No |
| Answer a quote | Yes | **Open** | No |
| See invoices | Yes | **Open** | **Open** |
| Contracts and contract calls | Yes | No | No |
| Rate a completed request in the portal | Yes | No | No |
| Add or turn off users of their own company | Yes (`manage/users`) | No | No |

The matrix `database/seeders/data/permission_matrix.csv` is the source of truth; the `client_user` column covers all client roles and Admin versus Viewer is decided by role code in the portal controllers on purpose. Rows marked **Open** are not defined in the sources above.

## 6. What a client must never see

Priority, coverage type, internal notes, expenses, GPS and geofence data, hold reasons, quality-check reasons, rework (shown as **In Progress**), technician phone or email, other clients' data, draft quotes and invoices, contract value and terms.
Company switches (default decided by the company): the technician's **name**, the **work photos** and the **SLA targets** can each be turned off. Only `show_sla_to_clients` is defined as a setting today; the other two are **Open**.

## 7. Status words (plain)

Pending, Quoted (the client keeps seeing Pending while the office prepares the quote: **Open**, confirm), Approved, Assigned, In Progress (also used for rework and hold), Pending Review (shown as In Progress: **Open**), Completed, Cancelled. Depot jobs show the stage only (received, ready for return, and so on) and the client's own site.

## 8. Feedback

- By **secure link** on every plan: `/feedback/{token}`. Stars 1 to 5 and a 0 to 10 score are required, a comment is optional. Link valid `feedback_link_days` (default 7), works once, one answer per completion, a reopened job gets a new link and the new answer replaces the old.
- A **Client Admin** can also rate from the portal.
- The Operations Manager is notified; 1 or 2 stars, or a score of 0 to 6, is Urgent.

## 9. Messages the client gets (email only)

Clients get **no in-app or push alerts**. Emails (`ClientEventMail`, branded): request created, approved, cancelled, technician assigned, ETA changed, technician arrived, depot received and ready, completed (feedback link), quote sent, invoice sent, invoice overdue, visit moved. The email button opens the portal request only when the contact has an active portal sign-in (and the site is in a Viewer's scope), otherwise a mailto to the company.

## 10. Design and responsive requirements

- Desktop: top bar with company logo and name, a left menu or top tabs, content max width about 1200 px, cards on white.
- Phone: single column, bottom bar, tables become stacked cards, no sideways scroll at 360 px.
- Light and dark, company colour as the accent through theme tokens; no hardcoded colours or fonts.
- Empty states for every list ("No requests yet.", "Nothing waiting for your answer.").
- Accessibility: visible focus, buttons at least 40 px high on phone, status never by colour alone.
- Public pages (`/i/{token}`, `/q/{token}`, `/feedback/{token}`) have their own throttle (30 a minute for `/i` and `/q`) and are separate from the signed-in portal.

## 11. Security rules

- Scope on every query (company and, for a Viewer, site). A record outside scope is 404.
- Plan gate and role gate on every route; a client role is blocked from every office route (`DenyClientRole`).
- Never put a token, code or link in an audit row or the message log.
- Files and PDFs are served through checked routes, never by direct path.
- Audit rows for sign-in, raise, edit, cancel, quote answer and rating.

## 12. Not in scope (Release A)

Payment button or gateway, client notes or chat, client-chosen priority, editing after approval, the public (signed-out) asset report (Part B of the QR spec), a client API.

## 13. Open questions for the owner

1. Can a Client User answer quotes and see invoices? Can a Viewer see invoices?
2. Should "Pending Review" show to the client as In Progress or as its own word?
3. Are the technician name and work photos company switches now? Where do they live in settings?
4. Should a Client Admin manage their own company's sites and contacts in the portal, or only users?
5. The D1 to D22 decisions of the Client portal spec: please add that file to `docs/specs/` so this document can be checked against it.
