# BrooklynAI — Architecture (Current Baseline)

**Status:** CURRENT — updated 2026-12-05. This document supersedes the
2026-11-29 "Architecture V4 — Approved Baseline" wherever the two conflict.
The modular-monolith + DDD direction of V4 is unchanged; what changed is
that the platform described there is now built, tested, and partially
verified live.

---

## 1. What BrooklynAI is

BrooklynAI is a workflow-automation platform (comparable to ViaSocket /
Zapier): a **trigger** fires, then a sequence of **actions** runs. The
first integration family is Google Workspace. The backend is a Laravel 12
API; a separate frontend team owns the production web app; a mobile app
consumes the same API.

Stack: PHP 8.2, Laravel 12, Sanctum (bearer tokens), Socialite,
google/apiclient, spatie/laravel-permission, darkaonline/l5-swagger.

## 2. Module map (Modular Monolith + DDD)

One Laravel application, one deployable. Modules own their domain logic
and talk to each other through contracts/interfaces, never by reaching
into another module's internals.

| Module | Owns |
|---|---|
| **Identity** | Users, login/register, Google/Facebook social login, `has_bot_access` gate |
| **Connections** | Google OAuth connections, capability scopes, token storage/refresh, `needs_reauth` state |
| **Integrations** | Catalog (triggers/actions definitions), Google clients, Google Picker (sessions/tickets/attach), language files |
| **Automation** | Workflows, triggers, steps, validation, variable discovery, Picker attach into workflow config |
| **Execution** | Poll strategies, run engine, action handlers, test runs, executions history |

## 3. Core engine rules

- A workflow = 1 trigger + ordered action steps. Statuses: `draft`,
  `active`, `paused`. Drafts may hold incomplete config; **Validate /
  Activate is the gate** (`POST /api/workflows/{id}/validate` returns
  `{valid, errors}` with HTTP 200).
- Template values are `{{ path }}` strings (e.g.
  `{{ trigger.output.email }}`). A field path is required
  (`{{ trigger }}` alone is invalid). Variables carry availability
  (`guaranteed` / `optional`); null embedded in text resolves to an
  empty string; object/array values embedded in text fail at execution
  by design.
- Unimplemented catalog nodes (Docs, Calendar today) are rejected at
  save/validate/activate with `not_implemented`.
- **Test runs** (`POST /api/workflows/{id}/test-run/preview` and
  `/test-run`, modes Latest / Sample / Custom) execute real actions with
  `trigger_source: test`. Latest providers are read-only: they never
  touch poll cursors, snapshots, or `next_poll_at`. Draft and paused
  workflows can be tested without activating.
- **Scheduler:** `POST /api/internal/scheduler/tick` (bearer
  `INTERNAL_SCHEDULER_TOKEN`; empty token → 503, wrong → 401). A trigger
  runs on the first tick at/after its `next_poll_at`; effective spacing
  = `ceil(interval / tick period) × tick period`. The tick is driven by
  a Google Apps Script timer (zero-cost decision; Jobs & Workers were
  rejected on cost). **Known limit:** executions run inline inside the
  tick request — locally, 3 executions exceeded PHP's 60s
  `max_execution_time` (executions still completed). Production tick
  budget / queueing is an open readiness item.

## 4. Audiences and platform routing

Three clients share one backend. Audience is carried explicitly, never
inferred from the request path:

- **web** — the production website (aibrooklyn.net). Default everywhere.
- **mobile** — the mobile app. Identified by `X-Client-Platform: mobile`
  where a flow needs it.
- **spa** — the `/app` test console (see §5). Identified by
  `X-Client-Platform: spa`, sent centrally by the console's API client.

Audience-aware flows (all additive; web behaviour is byte-identical to
before):

- **Google login:** website uses `GET /api/auth/google/redirect` →
  `/callback` → lands on the website with `?token=`. The console uses
  `/redirect-spa` → `/callback-spa` → lands on `/app?token=…#/login`.
  Separate Google callback addresses; both registered in Google Cloud
  Console. Login-only: no account creation, `has_bot_access` required.
- **Google connections:** the platform is stored on the OAuth state row
  at flow start. The callback lands on the web redirect, the mobile
  deeplink (`FRONTEND_CONNECTIONS_REDIRECT_MOBILE`), or the console
  redirect (`FRONTEND_CONNECTIONS_REDIRECT_SPA`, falling back to web
  when unset). Success appends `?status=connected`, failure
  `?error=<code>`.
- **Google Picker:** sessions carry a platform (`web` / `mobile` /
  `spa`). Hosted Picker replies to the origin for that platform (web →
  `FRONTEND_URL` origin; spa → `APP_URL` origin). Mobile uses the
  Google authorize + deeplink flow (`brooklynai://picker/result`).

Removing the test console later = delete the `/app` route, its
JS/CSS/blade, and its env vars. The `spa` backend branches become
harmless dormant paths; no API shape changes.

## 5. The `/app` test console

`resources/views/app/spa.blade.php` + `public/brooklynai/` (Vue 3 global
build + Tailwind CDN, hash routing, no build step) is a **development
verification console only** — not the production frontend. It calls the
real APIs (no mocks), holds no business logic of its own, and must never
change API shapes. It includes a public landing page (`#/landing`),
EN/AR UI with RTL, a visual workflow editor (variables picked as chips,
array fields built as slots — users never type JSON syntax), Run Test,
and an API Activity log (redacted, localStorage, max 200 entries).

On production the console is gated by HTTP Basic Auth
(`SPA_BASIC_AUTH_USER` / `SPA_BASIC_AUTH_PASSWORD`; gate active only
when both are set). Team testers use dedicated `has_bot_access`
accounts; their test data lives in production data.

## 6. Google scope policy (strict allowlist)

| Capability | Scope |
|---|---|
| Gmail (send only) | `gmail.send` |
| Drive / Sheets / Forms | `drive.file` (user-selected files via Picker) |
| Calendar | `calendar.calendarlist.readonly`, `calendar.events` |
| Analytics | `analytics.readonly` |

No Google Restricted Scopes. No Gmail inbox reading. No full Drive
access. Forms runs on `drive.file` only (verified live); no
Forms-specific scope is requested. OAuth tokens are encrypted at rest
and never exposed in API responses. Capability is derived from granted
scopes (`CapabilityScopeMap`); one `drive.file` connection serves
Drive + Sheets + Forms.

Known pre-existing out-of-allowlist scope requests in legacy clients
(Gmail read/modify clients, Docs `documents`/full drive, Calendar
`calendar.readonly`) are unused by the catalog and tracked for cleanup;
they are not part of any live flow.

## 7. Environment map

Each variable appears **exactly once** per `.env` file. Local and
production are separate files; never mix values.

**Both environments (per-environment values):**
- `APP_URL` — local `http://localhost:8000`, production the DO domain.
  Drives `url()` generation (Picker hosted URL, mobile Picker callback,
  console login landing). Wrong `APP_URL` breaks Picker and console login.
- `FRONTEND_URL` — hosted Picker postMessage origin for web sessions
  (origin only; HTTPS in production).
- `FRONTEND_CONNECTIONS_REDIRECT` — web connection-callback landing.
- `FRONTEND_CONNECTIONS_REDIRECT_SPA` — console connection landing
  (unset → web fallback).
- `GOOGLE_REDIRECT_URI`, `GOOGLE_REDIRECT_URI_SPA`,
  `GOOGLE_CONNECTIONS_REDIRECT_URI` — Google → server callbacks. Must
  match Google Cloud Console Authorized redirect URIs
  character-for-character (3 local + 3 production on the main client;
  the mobile Picker client registers `…/api/picker/mobile/callback`).

**Same value everywhere:** `FRONTEND_CONNECTIONS_REDIRECT_MOBILE=brooklynai://connections/google`.

**Production only:** `SPA_BASIC_AUTH_USER`, `SPA_BASIC_AUTH_PASSWORD`,
`INTERNAL_SCHEDULER_TOKEN` (empty → tick 503, nothing polls).

**Local only:** `FRONTEND_API_BASE_URL=http://localhost:8000/api`.

**Leave unset:** `GOOGLE_LOGIN_URL` (website sign-in landing override;
unset defaults to aibrooklyn.net). `GOOGLE_LOGIN_SPA_URL` is retired —
delete it.

## 8. Deployment checklist (production)

1. Google Cloud Console: all production callback URIs registered.
2. Push code. Run `php artisan migrate` (Picker `resource_type`,
   sheet trigger snapshots).
3. Set the production env additions (SPA redirect URIs + Basic Auth).
4. `php artisan optimize:clear`.
5. Verify in order: **website sign-in first** (real users), then test
   view lock, console Google sign-in, one connection, one Picker attach.
6. Watch the first scheduler ticks.
7. Rollback = previous deploy + remove the SPA env vars. No destructive
   migrations exist in this codebase's recent work.

## 9. API documentation

Swagger UI at `/api/documentation` (75 operations). Annotation classes
are PSR-4 one-class-per-file under `app/Modules/**/Swagger/` — stacked
or shared-file schemas are skipped by swagger-php. Deliberately
undocumented: the internal scheduler tick and the Facebook leads
webhook. The six Facebook account routes await an annotate-or-exclude
decision. The register annotation follows the pending Batch-1 register
behaviour decision (see PROJECT_STATUS.md).

Responses localize via `Accept-Language` (`en` / `ar`). The mobile
contract is `docs/06_MOBILE_API_CONTRACT.md` (screen-by-screen,
zero-inference). When API behaviour changes, update both Swagger and
the mobile contract in the same change.
