# BrooklynAI — Google Integrations Reference

**Status:** CURRENT — updated 2026-12-05. Replaces the 2026-11-24 master
plan (which described Sheets/Forms as "not started"). This document is
the integration truth: what exists, what is verified, and what remains.

---

## 1. Status matrix

| Integration | Triggers | Actions | Scope | Status |
|---|---|---|---|---|
| **Forms** | 1 (`new_form_response`) | 5 | `drive.file` | ✅ Verified live (poll → actions, 2026-12-05) |
| **Sheets** | 3 | 21 | `drive.file` | ✅ Verified live as action; trigger tests in checkpoint-2 remainder |
| **Drive** | 3 | 14 | `drive.file` | ✅ Verified live as action; trigger tests in checkpoint-2 remainder |
| **Gmail** | 0 | 1 (`send_email`) | `gmail.send` | ✅ Verified live (send-only; CC/BCC + HTML variants in remainder) |
| **Calendar** | 0 | 5 | `calendar.calendarlist.readonly`, `calendar.events` | ⏳ Planned for v1 — catalog marks `implemented: false`, no handlers |
| **Docs** | 0 | 7 | `drive.file` | ⏳ Planned for v1 — catalog marks `implemented: false`, no handlers |
| **Analytics** | 0 | 5 | `analytics.readonly` | ⚠️ Catalog claims implemented but **no handlers are registered** — Preview resolves, Run fails. Honesty fix (`implemented: false` on all 5 actions) prepared, awaiting owner decision |

Catalog totals: 7 integrations, 7 triggers, 58 actions (41 executable
today). Unimplemented nodes are rejected at save/validate/activate with
`not_implemented`.

### Live evidence (checkpoint 2, Gate 1 — 2026-12-05)

Workflow "Hero": Forms `new_form_response` → Sheets `add_new_row` →
Gmail `send_email` → Drive `create_file`. Execution #12,
`trigger_source: poll`, completed 17:21:27–17:21:37 Cairo: Sheets row
`Sheet1!A6:D6` written, Drive file `brooklynai-response-<response_id>.txt`
created, Gmail message sent and received. Forms/Sheets/Drive/Gmail may
be described as **verified live**, bounded to this evidence.

Checkpoint 1 (Forms → Gmail dynamic respondent mail) also passed live
2026-12-01 (executions 2–3, poll). Explicit inbox confirmations for the
two checkpoint-1 respondent addresses are still owed.

## 2. Per-integration notes

### Forms (`drive.file` only — settled)
- `forms.get` and `forms.responses.list` work under `drive.file`
  (verified live 2026-12-01 and 2026-12-05). **Do not add
  Forms-specific scopes** unless a real permission failure proves one
  necessary and the owner approves.
- Payload: flat fields + `output` object. `trigger.respondent_email`
  and `trigger.output.email` alias the same computed email (Google-
  collected respondent email first, else the email-question answer).
  There is no top-level `trigger.email`. `answers` are guaranteed;
  email/name/phone are optional.
- Question mapping keys on `Question.questionId` (responses key answers
  by questionId, not item id — fixed 2026-12-01).

### Sheets (`drive.file`)
- 3 triggers (row-based, snapshot-backed via
  `sheet_trigger_snapshots`), 21 actions. `spreadsheet_changed`
  exposes only `spreadsheet_id`; row triggers expose
  `spreadsheet_id`, `row_key`, `row`.
- Array-shaped action fields (`add_new_row.values`,
  `update_spreadsheet_row.values`, `get_rows_from_range.ranges`) are
  JSON scalar arrays in config; the test console edits them as slots.
  Nested shapes (`add_multiple_rows.values` 2D,
  `batch_update_cell_values.requests`, formatting objects) stay raw
  JSON fields.

### Drive (`drive.file`)
- 3 triggers: `file_created`, `file_updated`, legacy
  `new_or_updated_file_in_folder`. **`file_deleted` was removed
  permanently** (Changes API `removed` behaviour unreliable) — never
  reintroduce it. Shared Changes logic and pagination preserved.
- 14 actions. Picker attach config keys: trigger `folder_id`; actions
  `file_id`, except `create_folder` → `folder_id`.

### Gmail (`gmail.send`, send-only)
- One action: `send_email` (`to` required email, optional `cc`/`bcc`,
  `subject`, `body`, `is_html` default true). Address validation and
  CR/LF header-injection rejection run after template resolution.
- No inbox reading, no labels, no restricted scopes — by design.

### Calendar / Docs / Analytics (v1)
- Catalog entries exist with `implemented: false` (Calendar, Docs) so
  clients can render "planned" states; save/validate/activate reject
  them. Analytics is the exception above — fix pending decision.
- No execution handlers are built for Calendar/Docs; building them is
  v1 work and needs owner approval on scope behaviour first.

## 3. Connections & capabilities

- One Google connection per Google account; capabilities derive from
  granted scopes. A `drive.file` connection reports capabilities
  `["drive", "sheets", "forms"]`.
- `GET /api/connections/{id}`, `POST /api/connections/{id}/reconnect`
  (upserts in place). Connection payload includes `capabilities`,
  `has_refresh_token`, `token_expires_at`, `needs_reauth`,
  `incomplete`.
- Token refresh: 60s pre-expiry, per-request memoized resolver.
  `invalid_grant` persists `needs_reauth`; successful refresh restores
  active. Revocation is detected on refresh attempt only (no live
  ping). Never revoke a real token to test this — logic/test checks
  only.
- A transient refresh failure (no `invalid_grant`/`invalid_client`)
  succeeds on retry — seen live 2026-12-01; one retry before
  reconnect.

## 4. Google Picker

User-selected Drive resources only — the backend never browses Drive
freely. Flow: `POST /api/picker/start` (requires a `drive.file`
connection, else 409 `drive_connection_required`) → hosted page or
mobile authorize → `complete` / mobile callback → single-use ticket
(300s TTL) → `attach` writes the resource id into workflow config.
Attach validates node + resource type + Drive re-verification **before**
consuming the ticket, so rejected attaches don't burn tickets. Redeem
must not be called before attach. `complete` can return HTTP 200 with
`{status: 'failed'}` — judge `status`, not only the HTTP code.

Platforms: `web`, `mobile`, `spa` (test console). Hosted page replies
to the platform's origin (web → `FRONTEND_URL`; spa → `APP_URL`).
Mobile: authorize URL built in code from `APP_URL`
(`/api/picker/mobile/callback`, registered on the mobile Picker
client), deeplink return `brooklynai://picker/result`. The mobile
server chain (start → pick → callback → verify → success deeplink →
attach) was verified end to end locally 2026-12-05; real-device
deeplink handling is tested against the production domain.

Resource types: `drive_file`, `spreadsheet`, `form`, `folder`.
Catalog fields carry Picker metadata (`picker: {resource_type,
mime_type}`; `mime_type` null for `drive_file`). Picker metadata is
cached 300s per user+connection+file for listing endpoints only —
execution paths never read the cache.

## 5. Execution & polling

- Poll strategies per trigger source; snapshots/cursors advance only
  on successful handling (Drive: `skipped('no_new_changes')` without
  advancing the page token past unmatched changes; Forms: in-flight
  responses classify as `response_in_flight`).
- Test runs share payload builders with poll strategies, so test
  payloads cannot drift from production payloads.
- Idempotency: test executions use `test:` keys; production executions
  dedupe per trigger event.

## 6. Remaining work (checkpoint-2 remainder + v1)

Checkpoint-2 remainder: Drive trigger test, Sheets trigger test, Gmail
distinct CC/BCC + HTML variants, empty-Picker-field activation gate,
Picker Drive folder/file attach evidence, reconnect upsert evidence,
`needs_reauth` logic/test check, checkpoint-1 inbox confirmations,
final API Activity export.

v1: Calendar, Docs, Analytics handlers + catalog honesty (Analytics
decision first). Production readiness: tick execution budget
(queueing vs inline), unauthenticated-API 401 handling (currently a
500 `RouteNotFoundException` for non-JSON requests — fix prepared,
awaiting go-ahead).
