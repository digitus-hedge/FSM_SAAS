# PVD: Proof video at punch-in and punch-out (requirements)

**Module requirements, two phases** | Register items PVD-01 to PVD-14 (new, not in the Release B register) | Based on Blueprint v3.17 | **Draft for owner review. Nothing is built. Phase A starts only after the owner signs section 12** | December 15, 2026

Labels in this document use the default words (service request, client, technician). In the product every renamed word goes through the `term()` helper.

## 1. Purpose and scope

A technician records a short video when starting work and again when finishing, as proof of work. The video is recorded live in the phone's browser, uploaded in the background in small pieces, and watched by office staff on the request page and the review page. **Punching never waits for a video.** The punch time and GPS are saved at once; the video attaches when its upload finishes.

**Phase A (build first, then the owner tests on real phones)**

- PVD-01 recorder in the browser (live camera only, 720p, low bitrate, 30 seconds at most).
- PVD-02 chunked, resumable background upload, with the clip kept in IndexedDB until it is sent, progress and retry.
- PVD-03 a private storage disk named `proof`, switchable to S3 compatible storage by configuration.
- PVD-04 table `punch_videos` and the status flow.
- PVD-05 storage check at `policy` and `init` against the plan allowance, counted in the company's storage usage.
- PVD-06 company settings (video at punch-in and at punch-out each off, optional or required; audio on or off) and the plan key `punch_video`.
- PVD-07 "Proof videos" card on the office request page and on the review page.
- PVD-08 a small hourly sweep that closes clips that never arrived and removes abandoned partial files (needed so no row stays "waiting" forever).

**Phase B (after the owner has tested Phase A on real phones and approved it)**

- PVD-09 ffmpeg processing (queued): check the clip, convert to 720p H.264 when ffmpeg exists, make a better poster.
- PVD-10 retention: delete videos automatically after a set period, as a company setting (default 60 days).
- PVD-11 the view audit (who watched which video).
- PVD-12 the Keep pin (a kept video is not deleted by retention).

**Out of scope for both phases**

- **Moving photos, documents and other files to private storage.** Photos stay on the public disk exactly as they are today. That is the next, separate task. Only the new videos use the private disk.
- Showing videos to clients. Clients never see them (D11).
- Picking a video from the phone's gallery or a file picker. Not now, not as a fallback (D4).
- An API (blueprint section 8 is not built for any module), WhatsApp, trimming or editing, blurring faces, live streaming.
- A video at resume after a hold. Only punch-in and punch-out (D3).

**Needs first:** the Field View punch flow (built), the queue worker (already required for all email), the scheduler cron. Phase B also needs ffmpeg on the production server.

**Sources.** Blueprint v3.17 sections 3 (browser features, files), 4 (offline queue), 6 (plans and limits), 7.9a (usage), 11 (tables), 13 (security); `CLAUDE.md`; the code as it stood on December 15, 2026.

**Gaps and conflicts found between the documents and the code.** Each has a decision below.

1. **Blueprint 6 says "Nothing is blocked" and "proof photos … are always accepted".** This module blocks new videos when the storage allowance is full (D1). Photos, punches and everything else stay unblocked. The blueprint needs one sentence added after approval.
2. **Blueprint 3 says files are private with signed URLs.** The code keeps photos on the public disk. Videos use a private disk from the start; photos are fixed in a later task.
3. **The offline queue (IndexedDB, service worker) is not built** for punches or photos. This module builds a small IndexedDB queue for videos only. It is not the general offline queue.
4. **The storage counter** (`usage:refresh`, daily) sums `attachments` only and can be a day old. A video is not an `attachments` row (that model assumes the public disk and has an enum `kind`). Videos are counted through one shared helper (D8).
5. **Server limits.** Apache `Timeout` is 60 seconds and production limits are unknown (nginx allows 1 MB a request by default). Chunks are 768 KiB so one request always fits.

## 2. Decisions to review before building

Every decision below is the owner's answer to the 12 questions of December 15, with the two changes of the same day. Marked **Approved** unless noted. Nothing else is final until section 12 is signed.

| # | Decision | Status |
|---|---|---|
| D1 | **Blocking at the storage limit applies to video only.** A video that would take the company over its plan allowance is refused with a clear message. The punch, photos, notes, signatures and every other upload are never blocked. This is an exception to blueprint 6, written into the blueprint after approval. | Approved |
| D2 | **Audio is off by default**, with a company switch (`punch_video_audio`). | Approved |
| D3 | **Which punches.** Every punch-in and every punch-out, including a second visit after rework. Not the resume after a hold. | Approved |
| D4 | **No camera, permission denied or unsupported browser.** The technician chooses a reason and continues; the clip is recorded as skipped and flagged to the office. There is never a file picker or gallery fallback. | Approved |
| D5 | **Length and size.** The recorder stops itself at 30 seconds. The server refuses a clip over 45 seconds or 25 MB. Recording is 1280 by 720, 24 frames a second, about 1 Mbps video. | Approved |
| D6 | **Retention** (Phase B): default 60 days, adjustable 14 to 365, counted from the day the upload finished. A **Keep** pin exempts a video; a kept video still counts as storage. | Approved, Phase B |
| D7 | **Plans.** Plan key `punch_video`: Professional and Enterprise yes, Starter no. A missing key means no. The allowance numbers stay the Aiywah owner's call. | Approved |
| D8 | **Same storage allowance.** Videos and posters count in the same company storage as everything else. One helper, `StorageUsage`, is the only place that sums storage, and both `usage:refresh` and the limit check use it. | Approved |
| D9 | **Viewing audit** (Phase B): one audit row for each user, video and day (company time). | Approved, Phase B |
| D10 | **ffmpeg** (Phase B): required on the production server, optional in development. Without it the browser's file is kept as it is. | Approved, Phase B |
| D11 | **Clients never see videos.** There is no portal route and the portal's field list does not include them. | Approved |
| D12 | **Notice text** on the recorder: "This video is kept for {n} days and can be watched by your managers." In Phase A, where retention does not exist yet, the text is "This video can be watched by your managers." The legal wording is the company's. | Approved |
| D13 | **Uploader.** A small protocol of our own on the technician routes (no new package). | Approved |
| D14 | **Two phases** as in section 1. Phase B is not started before the owner approves Phase A after real-phone testing (section 11). | Approved |
| D15 | **"Required" means a clip must be recorded**, or a reason chosen under D4. It never means the upload is finished. An unfinished upload never blocks punch-out or review; it shows as a flag. | Approved |
| D16 | **Where a skipped or missing video shows.** A chip on the request page and the review page ("Not recorded: camera denied", "Not received", "Not saved: storage full"). No email or message in either phase. | Approved |

## 3. Who can do what

| Action | Who | Rule |
|---|---|---|
| Record and upload | The technician assigned to the job (field technician, team lead working the job, vendor technician) | The same check as punching (`authorizeTech`). A master request or another technician's trade is a 404, as for punching. |
| See the status chip of their own clip | The same technician | On the job page. They cannot play it back after sending. |
| Watch a video | Office users with `sr.view` at `full`, `grantable`, `view_only` or `record_level` narrowed by `ServiceRequestAccess::narrowVisible()` | The same people who can open the request. Finance (`view_only`) can watch. Client roles never. |
| Change the video settings | `settings.manage` full (Company Admin) | On the company settings page. |
| Keep a video (Phase B) | `sr.qc` full (Company Admin, Operations Manager) | A permission key, not a role code. |

No new permission key. Any other role gets a 403 on the settings and a 404 on someone else's video.

## 4. Data this module reads and writes

**New table `punch_videos`** (Phase A). Every company table has `tenant_id`; the model uses `BelongsToTenant`.

| Column | Type | Notes |
|---|---|---|
| id, tenant_id | | |
| service_request_id | BIGINT UNSIGNED | |
| punch_id | BIGINT UNSIGNED | The `service_request_punches` row. The row is created in the same request as the punch. |
| technician_user_id | BIGINT UNSIGNED | |
| kind | ENUM('punch_in','punch_out') | |
| client_event_uuid | CHAR(36) | Made on the phone; unique with `tenant_id`. A repeat of the same punch gives the same row. |
| status | ENUM('pending_upload','uploading','ready','skipped','failed') | See section 6.1. Phase B adds `processing` and `expired`. |
| skip_reason | ENUM('camera_denied','no_camera','unsupported','record_error','storage_full','other') NULL | |
| skip_note | VARCHAR(255) NULL | Only for `other`. |
| error_code | VARCHAR(40) NULL | For `failed`: `not_received`, `hash_mismatch`, `bad_file`, `too_long`. |
| storage_disk | VARCHAR(40) NULL | The disk name when the file was stored, so a later move of the disk does not strand old files. |
| storage_path, poster_path | VARCHAR(500) NULL | Tenant-prefixed, for example `t12/sr/340/punch/{uuid}.mp4`. |
| mime_type | VARCHAR(60) NULL | `video/mp4` or `video/webm`. |
| size_bytes, received_bytes, poster_size_bytes | BIGINT UNSIGNED | `size_bytes` is declared at the start and checked at the end. |
| duration_seconds | DECIMAL(5,1) NULL | |
| width, height | SMALLINT UNSIGNED NULL | |
| sha256 | CHAR(64) NULL | Sent by the phone, checked at the end. |
| has_audio | BOOLEAN | |
| recorded_at_device | TIMESTAMP NULL | |
| upload_started_at, last_chunk_at, completed_at | TIMESTAMP NULL | |
| created_at, updated_at | | |

Indexes: unique `(tenant_id, client_event_uuid)`, `(tenant_id, service_request_id)`, `(tenant_id, status)`.

**Changed tables**

- `tenant_settings`: `punch_video_in_mode` and `punch_video_out_mode` (ENUM `off`, `optional`, `required`, default `off`) and `punch_video_audio` (BOOLEAN default false). Phase B adds `punch_video_retention_days` (SMALLINT, default 60).
- `plans.features`: key `punch_video` (migration, Professional and Enterprise true).
- `service_request_punches`: no change.

**Phase B adds to `punch_videos`:** `expires_at`, `kept_at`, `kept_by_user_id`, `processed_at`, `original_size_bytes`, `process_error`.

**Files**

- A private disk `proof`, set in `config/proof.php` and `config/filesystems.php`. Default: the local driver, root `storage/app/private/proof`, no public URL. The name of the disk in use is `config('proof.disk')`, read from `PROOF_DISK` (`proof` now; an S3 compatible disk such as R2 or MinIO later, which needs the Flysystem S3 package and is not part of this module). All code reads and writes through `Storage::disk(config('proof.disk'))`.
- Partial uploads go to `storage/app/private/video-staging/{id}.part` on the local disk, always.
- Photos and every other file are not touched.

**Audit** (`AuditLogger::log`, never the file name or the video). Phase A: `punch_video.skipped` (with kind and reason) and `punch_video.failed` (with error code). Phase B: `punch_video.viewed`, `punch_video.kept`, `punch_video.unkept`, `punch_video.expired` (a count and the retention days).

## 5. Screens

### 5.1 Technician: recording (PVD-01)

On the job page, in the Punch in card and in the Punch out card, when the mode of that punch is `optional` or `required`:

1. A button "Record start video" (or "Record finish video"). It opens a full-screen recorder with a live preview from the rear camera, a Record button, a timer counting to 30 seconds, a Stop button, and the notice of D12.
2. After stopping (or after 30 seconds): a preview of the clip with **Use this video** and **Record again**.
3. After "Use this video" the card shows "Video ready (12 s, 1.8 MB)" with a Remove link, and the **Punch in** button is the normal one. In `required` mode the Punch button stays disabled until a clip is ready or a reason is chosen (5.2).
4. The clip, its poster frame and its details are saved in IndexedDB at once. The punch form carries only the video's details (id, kind, size, length, type, hash), not the file.

Camera or recording problems go to the reason list of 5.2.

### 5.2 Technician: no video (D4)

A link "I can't record a video" under the button, always available. It opens a short list: Camera permission denied, No camera on this phone, This browser can't record video, The recording failed, Other (with a short note). The choice is sent with the punch. In `required` mode this is the only way to punch without a clip.

### 5.3 Technician: upload status (PVD-02)

After the punch the page shows a chip for each clip: "Video waiting to upload", "Video 40%", "Waiting for network", "Video sent", "Video not saved: storage full", "Upload failed" with a **Retry** button. The status of a clip survives a page change and a restart of the app, because the upload script is loaded on every technician page and continues from IndexedDB.

### 5.4 Office: Proof videos card (PVD-07)

On the request page (technician section) and on the review page: a "Proof videos" card with one row for each punch that has a video row: kind (Start, Finish), technician, punch time, distance from the site, then the poster with a play button that opens an inline player (`preload="none"`, controls, `playsinline`). Below it the status chip, duration and size. A clip that is not `ready` shows only its chip (D16). The card is hidden when the request has no video rows and the plan has the key.

### 5.5 Company settings (PVD-06)

A "Proof video" section on the company settings page, shown only when the plan has `punch_video`: **Video at punch-in** and **Video at punch-out** (Off, Optional, Required) and **Record sound** (off by default). A line "Videos use your company's file storage." Phase B adds **Keep videos for** (days).

## 6. Business rules

### 6.1 Status flow (PVD-04)

| Status | Meaning | Next |
|---|---|---|
| `pending_upload` | The punch is saved with its video details; no byte has arrived yet | `uploading`, `skipped` (storage full at init), `failed` (`not_received`) |
| `uploading` | Some chunks have arrived | `ready`, `failed` |
| `ready` | The file is complete, checked and stored | (Phase B: `processing`, then `ready`; `expired`) |
| `skipped` | No clip, with a `skip_reason` (chosen by the technician, or `storage_full` set by the server) | final |
| `failed` | The clip never arrived or was not valid, with an `error_code` | final |

### 6.2 Settings and the punch (PVD-06, D3, D15)

- The effective mode of a punch is the company setting, or `off` when the plan lacks `punch_video`.
- `off`: the page shows no video control and the server ignores any video details.
- `optional`: the technician may record, give a reason, or do neither.
- `required`: the punch request must carry a video id with its details, or a skip reason. Without either the server refuses the punch with the message in section 9. The server cannot see the file, so it trusts the declaration and later marks the row `failed` / `not_received` if the clip never arrives.
- The punch is saved first and always, whatever happens to the video. The video row is created in the same database step as the punch.
- A repeated punch (same `client_event_uuid`) gives the same video row and creates no second one.

### 6.3 Policy check (PVD-05)

`GET jobs/{sr}/video/policy?kind=punch_in|punch_out` runs when the job page opens and returns: `mode`, `max_seconds` (30), `audio`, `chunk_bytes` (786432), `can_store` and, when false, `reason` and the message. `can_store` is false when the plan lacks the key or when `used + 25 MB` is over the plan allowance. When it is false the page shows the message instead of the recorder and the technician punches normally; in `required` mode the reason `storage_full` is recorded automatically.

### 6.4 Upload (PVD-02, D13)

All on the technician route group (sign-in, `DenyClientRole`, the `authorizeTech` check, the CSRF header, `throttle:240,1`).

1. **init** `POST jobs/{sr}/video/uploads` with the video id. Finds the row made by the punch (a 409 `punch_not_saved` if the punch has not arrived yet, to be retried). Re-checks the storage rule with the declared size (6.5). Rules: type `video/mp4` or `video/webm`, size 1 KB to 25 MB, length at most 45 seconds. Creates the staging file and returns `received_bytes: 0` and `chunk_bytes`. Calling init again for a row that has started returns its `received_bytes` (this is how a resume starts).
2. **chunk** `PATCH jobs/{sr}/video/uploads/{video}` with `X-Upload-Offset` and the raw bytes (at most 768 KiB). The offset must equal `received_bytes`, otherwise a 409 with the real `received_bytes` and the phone continues from there. The total can never pass the declared size.
3. **poster** `POST jobs/{sr}/video/uploads/{video}/poster`, a JPEG of at most 150 KB made by the phone from a frame of the clip (the file starts with the JPEG signature). Optional; a clip with no poster shows a plain placeholder.
4. **complete** `POST jobs/{sr}/video/uploads/{video}/complete`. The server checks `received_bytes` equals the declared size, the SHA-256 when the phone sent one, and the file signature (an MP4 has `ftyp` at byte 4; a WebM starts with the EBML bytes `1A 45 DF A3`). It moves the file to the proof disk, sets `status = ready`, and adds its size to the usage counter. A wrong hash or signature sets `failed` with the code and the staging file is deleted.
5. **status** `GET jobs/{sr}/video/uploads/{video}` returns the status and `received_bytes`.

Binding of `{video}` is scoped by company, request and the signed-in technician (another's is a 404). Each upload takes any number of separate requests, so a slow or broken network only repeats the last chunk.

The phone retries with waits of 2, 5, 15, 30 and then 60 seconds, and retries at once when the browser reports it is online again. A 401 or 419 (session ended) pauses the upload and shows "Sign in again to finish sending your video"; the clip stays in IndexedDB and continues after sign-in. A 422 `video_storage_full` stops the upload, shows the message, and removes the clip from the phone.

### 6.5 Storage rule (PVD-05, D1, D8)

`StorageUsage::bytes($tenantId)` is `SUM(attachments.size_bytes)` (not deleted) plus `SUM(size_bytes + poster_size_bytes)` of `punch_videos` in status `ready`, plus the declared `size_bytes` of rows in `pending_upload` or `uploading` (space already promised). The limit is `plans.storage_gb_limit` times 1024 cubed; `null` means no limit. A video is refused when `used + declared size` is over the limit. The refusal never touches the punch. `usage:refresh` uses the same helper (its `ready` rows only), and the counter is also raised by the size of each finished upload.

### 6.6 The sweep (PVD-08)

`punch-video:sweep`, hourly, with no company hour:

- A row in `pending_upload` or `uploading` more than 72 hours after the punch becomes `failed` / `not_received`, with its audit row.
- A staging file with no change for 48 hours is deleted.

### 6.7 Plans, permissions, isolation

- Plan gate: `$tenant->hasFeature('punch_video')`. A lost plan makes every mode `off`; existing videos stay viewable.
- Videos are served only through an authorised route (6.8). There is no public URL and no entry in the `public` disk.
- Every route is company scoped. Another company's request or video is a 404.

### 6.8 Serving (PVD-07)

`GET service-requests/{sr}/punch-videos/{video}/stream` and `/poster`, inside the office route group (sign-in, `DenyClientRole`). The check is `sr.view` at a view level plus `narrowVisible()` on the request. The response sends the file with range support so the player can seek, `Content-Type` from the row, `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`. On a later S3 disk the same check is followed by a 5 minute signed redirect.

### 6.9 Phase B rules (written now so Phase A leaves room)

- **Processing (PVD-09).** After `complete` a queued job `ProcessPunchVideo` runs (status `processing`, the clip is still playable). With `FFPROBE_BIN` and `FFMPEG_BIN` set it checks the length and codec, converts to H.264 at 720p or less (CRF 28, AAC 64 kbps, `faststart`) and replaces the file, and makes a better poster. Without them it does nothing and the clip stays `ready`. A clip that ffprobe says is not a video, or is over 45 seconds, becomes `failed`. 3 tries, 300 seconds each.
- **Retention (PVD-10).** `punch-video:purge`, hourly, acts at 03:00 company time (`--force`, `--tenant`). It deletes the file and poster of a `ready` row whose age passed the retention days and that is not kept, sets `expired`, lowers the usage counter, and writes one audit row for each company run.
- **View audit (PVD-11).** Opening the stream or poster writes `punch_video.viewed` once for each user, video and company day.
- **Keep (PVD-12).** A Keep and an Unkeep action on the card for `sr.qc` full, with an audit row.

## 7. Events and wording

No email, notification or WhatsApp event is added in either phase (D16). `punch_video.*` are audit actions only.

## 8. API

None. The module is web only, as for every module until the API slice.

## 9. Exact messages

| Where | Text |
|---|---|
| Recorder notice (Phase A) | This video can be watched by your managers. |
| Recorder notice (Phase B) | This video is kept for {n} days and can be watched by your managers. |
| Record buttons | Record start video / Record finish video / Record again / Use this video / Remove |
| Reason link | I can't record a video |
| Reason list | Camera permission denied / No camera on this phone / This browser can't record video / The recording failed / Other |
| Required, nothing given | Record the start video, or choose why you can't, before you punch in. (finish: "…before you punch out.") |
| Ready chip | Video ready ({n} s, {size}) |
| Upload chips | Video waiting to upload / Video {n}% / Waiting for network / Video sent / Upload failed |
| Retry | Retry |
| Session ended | Sign in again to finish sending your video. |
| Storage full (technician) | Your company has used all of its file storage, so this video was not saved. Your punch was recorded. |
| Office chips | Not recorded: camera permission denied / Not recorded: no camera / Not recorded: browser can't record / Not recorded: recording failed / Not recorded: {note} / Not saved: storage full / Not received / Upload in progress / Video unavailable |
| Plan | Proof video is not in your plan. |
| Settings help | Videos use your company's file storage. |
| Server errors | `video_storage_full` (422), `video_plan` (403), `video_bad_type` (422), `video_too_large` (422), `video_too_long` (422), `video_offset_mismatch` (409, with the real offset), `video_incomplete` (422), `video_hash_mismatch` (422), `punch_not_saved` (409), `video_required` (422, section 6.2) |

## 10. Acceptance tests

Tests run on the MySQL test database like all others. The recorder itself cannot be tested by PHPUnit; it is covered by the real-device checklist (section 11).

### 10.1 Settings and punch (Phase A)

| # | Test | Expected |
|---|---|---|
| PVD-001 | Starter plan, mode saved as `required` | Treated as `off`; punch needs no video |
| PVD-002 | `off` | No video control on the page; video details in a punch request are ignored |
| PVD-003 | `optional`, punch with no video and no reason | Punch saved, no video row |
| PVD-004 | `required`, punch with neither | Refused with `video_required`; no punch saved |
| PVD-005 | `required`, punch with a reason | Punch saved; row `skipped` with that reason; audit `punch_video.skipped` |
| PVD-006 | Punch with a video id | Punch saved first; row `pending_upload` |
| PVD-007 | The same punch sent twice | One punch, one video row |
| PVD-008 | Company settings save | Admin saves the three settings; Finance and Operations Manager get 403; wrong value refused |

### 10.2 Upload (Phase A)

| # | Test | Expected |
|---|---|---|
| PVD-010 | Init, chunks in order, complete | `ready`; file is on the proof disk, not on the public disk; size and status right |
| PVD-011 | A chunk with a wrong offset | 409 with the real offset; nothing written |
| PVD-012 | Resume: send half, call init again | Returns the received count; the rest completes |
| PVD-013 | More bytes than declared | Refused |
| PVD-014 | Complete before all bytes | `video_incomplete` |
| PVD-015 | Wrong SHA-256, or a file that is not MP4 or WebM | `failed` with the code; staging file removed |
| PVD-016 | Over 25 MB, over 45 seconds, other type | Refused at init with the matching code |
| PVD-017 | Init before the punch exists | 409 `punch_not_saved` |
| PVD-018 | Another technician, another company, a master request | 403 or 404; no byte accepted |
| PVD-019 | Poster upload | A JPEG is stored; any other file is refused |

### 10.3 Storage (Phase A)

| # | Test | Expected |
|---|---|---|
| PVD-020 | Used plus 25 MB over the allowance | Policy says `can_store: false` with the message |
| PVD-021 | Space becomes full between punch and init | Init refused `video_storage_full`; row `skipped` / `storage_full`; the punch is untouched |
| PVD-022 | Unlimited plan (`null`) | Never refused |
| PVD-023 | Two uploads each fit alone but not together | The second is refused (promised space counts) |
| PVD-024 | A finished video | `StorageUsage` and the counter include it and its poster; `usage:refresh` gives the same number |
| PVD-025 | Photos and punches with the allowance full | Still accepted |

### 10.4 Viewing and isolation (Phase A)

| # | Test | Expected |
|---|---|---|
| PVD-030 | Operations Manager, Finance, Company Admin | Can stream the video and the poster; range request returns 206 |
| PVD-031 | Client Admin and Client Viewer | No route; the portal request page contains nothing about video |
| PVD-032 | Another company's video | 404 |
| PVD-033 | A request the user may not see (`narrowVisible`) | 404 |
| PVD-034 | Card on the request page and the review page | Shows rows, chips for skipped, failed, in progress; hidden without rows |
| PVD-035 | No file is reachable by a public URL | The proof disk path is not under `public/` and `/storage/...` does not serve it |
| PVD-036 | Response headers | `nosniff`, `private, no-store` |

### 10.5 The sweep (Phase A)

| # | Test | Expected |
|---|---|---|
| PVD-040 | Row waiting 72 hours | `failed` / `not_received`, one audit row |
| PVD-041 | Row waiting 10 hours | Unchanged |
| PVD-042 | Staging file 48 hours old | Deleted; a newer one stays |

### 10.6 Phase B

| # | Test | Expected |
|---|---|---|
| PVD-050 | ffmpeg set, a clip | Converted, smaller, still playable, poster replaced |
| PVD-051 | ffmpeg not set | Clip stays as it is, status `ready` |
| PVD-052 | A file that is not a video, or over 45 seconds | `failed` |
| PVD-053 | Retention 60 days | A 61 day old clip is deleted, row `expired`, counter lowered; a 59 day old clip stays |
| PVD-054 | A kept clip | Not deleted; Unkeep makes it eligible again |
| PVD-055 | Retention setting | 14 to 365 only; default 60 |
| PVD-056 | Viewing | One audit row for each user, video and day |
| PVD-057 | Keep | Only `sr.qc` full; others 403; audit rows |

## 11. Real-device test checklist (owner, before Phase B)

Run on a real phone with the app on the company address over HTTPS. Use one job for each case. "Pass" means what the last column says; anything else is reported back.

**Devices:** an iPhone with Safari (and, if used by technicians, the app added to the Home Screen) and an Android phone with Chrome. Do every row on both.

| # | Case | How | Pass |
|---|---|---|---|
| 1 | Normal record and punch | Mode Optional. Record about 15 s, Use this video, Punch in | Punch saved at once; the chip goes from waiting to 100% to "Video sent"; the office card plays it with sound off |
| 2 | Length limit | Record and do not stop | Stops itself at 30 s; clip is 30 s or less |
| 3 | Size and quality | Look at the size in the card after upload | Under about 5 MB; picture readable at 720p |
| 4 | No gallery | Look for any way to choose an old video | There is none |
| 5 | Required mode | Mode Required, try Punch without a clip | Button disabled; with a reason, the punch works |
| 6 | Slow 3G | Android Chrome DevTools remote debugging, network throttle "Slow 3G", record and punch | Punch is instant; the upload moves in small steps and finishes; the page stays usable |
| 7 | Airplane mode during an upload | Turn airplane mode on at about 40%, wait 30 s, turn it off | Chip shows "Waiting for network", then continues from where it stopped and finishes; no second copy on the office card |
| 8 | Close the app during an upload | Close the tab or app at 40%, open it again | The upload resumes by itself (on iPhone only while the app is open) |
| 9 | Expired session during an upload | Sign out in another tab, or wait for the session to end, mid-upload | Message "Sign in again to finish sending your video"; after signing in the upload finishes |
| 10 | Camera permission denied | Deny the camera when asked, then use "I can't record a video" | Reason list works; the punch is saved; the office chip says "Not recorded: camera permission denied" |
| 11 | Camera permission denied earlier | Block the camera in the browser settings first | Same as 10, no crash |
| 12 | Storage full | Set the plan allowance below current use (Aiywah owner) and open the job | Message shown instead of the recorder; punch works; the office chip says "Not saved: storage full" |
| 13 | Storage fills mid-way | Fill the storage after the punch but before the upload | Upload stops with the message; the punch is untouched |
| 14 | Sound switch | Turn "Record sound" on and off | Clip has sound only when on |
| 15 | Playback in the office | Open each clip on a desktop in Chrome, Safari and Edge | Plays and seeks. Note any browser that cannot play WebM (this is what Phase B conversion solves) |
| 16 | Another technician and a client | Open the video address as a different technician and as a client | Refused |
| 17 | Rework visit | Send a job back, punch in and out again | A second pair of clips, each with its own row |
| 18 | Battery and heat | Record three clips in a row | No freeze; clips are complete |

Findings go into the pull request or `docs/decisions.md`. Phase B starts only after the owner writes "Phase A approved" in section 12.

## 12. Review and approval

| Item | Name | Date | Answer |
|---|---|---|---|
| Checked against blueprint 3, 4, 6, 11 and 13, and the exception to blueprint 6 (D1) accepted | Project owner | | |
| Decisions D1 to D16, the new table, the settings columns and the error codes approved or changed | Project owner | | |
| Plan numbers for `punch_video` (which plans, the allowance) | Aiywah owner | | |
| Phase A signed for building | Project owner | | |
| Phase A tested on real phones (section 11) and approved; Phase B may start | Project owner | | |
| Developer confirms Phase A can be built without questions | | | |
