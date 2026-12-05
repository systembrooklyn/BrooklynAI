# 08 — Production Deployment & Operations

**Status:** CURRENT — updated 2026-12-05. Replaces the 2026-10-12
version (Gmail-polling operations removed — Gmail is send-only;
audience/console deployment added).

Target: DigitalOcean App Platform (current), any Linux host running
PHP 8.2+ / MySQL 8+ works. Production base:
`https://sea-turtle-app-vshwt.ondigitalocean.app`. The production
website (aibrooklyn.net) is a separate deployment consuming this API.

---

## 1. Required processes

| Process | Purpose | Required |
|---|---|---|
| Web server + PHP | Serves the API and the `/app` console shell | Yes |
| External clock (Google Apps Script) | POSTs the scheduler tick every 5 minutes | Yes |
| Mail transport | Password-reset OTP delivery | Yes |
| Laravel Scheduler (`schedule:run`) | Not used by the tick path | Optional |
| Queue worker | Not required today; executions run inline in the tick (see §5 budget note) | Optional |

Without the external clock, no triggers poll and no scheduled
workflows fire. Without mail transport, password reset silently
fails to deliver codes.

## 2. Deployment checklist

1. **Google Cloud Console:** Authorized redirect URIs on the main
   OAuth client — production + localhost versions of
   `connections/google/callback`, `auth/google/callback`,
   `auth/google/callback-spa` (6 total). The mobile Picker client
   registers `{APP_URL}/api/picker/mobile/callback`.
2. **Push code.** Run `php artisan migrate` (Picker `resource_type`,
   sheet trigger snapshots — additive migrations).
3. **Environment:** set the production additions in §6.
4. `php artisan optimize:clear`.
5. **Verify in order:** (1) website sign-in at aibrooklyn.net works;
   (2) `/app` asks for Basic Auth; (3) console Google sign-in returns
   to `/app`; (4) one connection + one Picker attach from the console.
6. **Watch the first scheduler ticks** (new poll strategies go live
   immediately; production has its own database).
7. **Rollback:** redeploy the previous version and remove the SPA env
   vars. No destructive migrations; the website flow is unaffected by
   SPA env removal.

## 3. External clock — Google Apps Script

Installed and verified 2026-10-12: 5-minute time-driven trigger,
manual `tick()` returned `{"ok":true,...}`, automatic invocations
clean. Apps Script only wakes, POSTs, authenticates, exits — no
workflow or integration logic.

Script Properties (Project Settings → Script properties):

| Property | Value |
|---|---|
| `INTERNAL_SCHEDULER_TICK_URL` | `https://sea-turtle-app-vshwt.ondigitalocean.app/api/internal/scheduler/tick` |
| `INTERNAL_SCHEDULER_TOKEN` | Same value as the Laravel env var |

Never put the token in script source, a Sheet, or logs.

```javascript
function tick() {
  const props = PropertiesService.getScriptProperties();
  const url = props.getProperty('INTERNAL_SCHEDULER_TICK_URL');
  const token = props.getProperty('INTERNAL_SCHEDULER_TOKEN');
  if (!url || !token) {
    console.warn('Missing INTERNAL_SCHEDULER_TICK_URL or INTERNAL_SCHEDULER_TOKEN');
    return;
  }
  const options = {
    method: 'post',
    contentType: 'application/json',
    headers: { Authorization: 'Bearer ' + token },
    muteHttpExceptions: true,
  };
  let response;
  try {
    response = UrlFetchApp.fetch(url, options);
  } catch (err) {
    console.warn('Scheduler tick network error: ' + err.message);
    return; // next tick in 5 minutes; the Laravel lock prevents overlap
  }
  const code = response.getResponseCode();
  const body = response.getContentText();
  if (code === 200) { console.log('Scheduler tick OK: ' + body.substring(0, 200)); return; }
  if (code === 401) { console.warn('Scheduler tick unauthorized (401). Token mismatch.'); return; }
  if (code === 429) { console.warn('Scheduler tick rate limited (429). Backing off.'); return; }
  if (code === 503) { console.warn('Scheduler tick server misconfigured (503). Verify Laravel env.'); return; }
  console.warn('Scheduler tick unexpected response: ' + code + ' ' + body.substring(0, 200));
}

function installTrigger() {
  ScriptApp.getProjectTriggers().forEach(function (t) {
    if (t.getHandlerFunction() === 'tick') ScriptApp.deleteTrigger(t);
  });
  ScriptApp.newTrigger('tick').timeBased().everyMinutes(5).create();
  console.log('Installed 5-minute trigger for tick()');
}
```

Constraints: consumer accounts ≈90 min/day trigger runtime (keep each
invocation well under ~18s average); `UrlFetchApp` timeout ≈60s;
triggers drift 1–3 minutes (`next_poll_at` is computed from actual
execution time, so drift is tolerated).

## 4. Scheduler tick endpoint

```
POST {APP_URL}/api/internal/scheduler/tick
Authorization: Bearer <INTERNAL_SCHEDULER_TOKEN>
```

- POST only (405 otherwise). Dedicated bearer token, constant-time
  comparison — not Sanctum. Empty configured token → 503; wrong → 401.
- Rate limit: `INTERNAL_SCHEDULER_RATE_LIMIT` per 60s (default 20).
- Global lock `scheduler-tick-global` (TTL
  `INTERNAL_SCHEDULER_LOCK_SECONDS`); lock held → `lock_held: true`,
  nothing processed. Stale-running sweep runs before the coordinator.
- Response: `{ ok, processed, executed, skipped, failed, lock_held }`.
- A trigger runs on the first tick at/after `next_poll_at`; effective
  spacing = `ceil(interval / 5min) × 5min` with the current clock.

## 5. Tick budget (known limit)

Executions run **inline** inside the tick request. Evidence:
2026-10-12 local tick ≈23.5s for one heavy workflow; 2026-12-05 three
inline executions exceeded PHP's 60s `max_execution_time` locally
(executions completed; the HTTP response timed out). Keep
`INTERNAL_SCHEDULER_BATCH_SIZE` conservative, measure production tick
durations after deploy, and treat queueing executions as the
production-readiness decision when load grows. Local testing:
`php -d max_execution_time=300 artisan serve`.

Recovery: stuck-running executions are swept by the stale-running
threshold (`INTERNAL_SCHEDULER_STALE_RUNNING_MINUTES`); failed
executions are inspectable per workflow in the console/API.

## 6. Environment variables

Each variable exactly once per `.env`. Local and production are
separate files.

**Core:** `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`,
`APP_URL=https://sea-turtle-app-vshwt.ondigitalocean.app` (drives
`url()` generation — Picker hosted URL, mobile Picker callback,
console login landing), `DB_*`, `CACHE_STORE` (shared/persistent),
`QUEUE_CONNECTION`.

**Google:** `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`,
`GOOGLE_REDIRECT_URI`, `GOOGLE_REDIRECT_URI_SPA`,
`GOOGLE_CONNECTIONS_REDIRECT_URI`, `GOOGLE_PICKER_API_KEY`,
`GOOGLE_PICKER_PROJECT_NUMBER`, `GOOGLE_PICKER_MOBILE_CLIENT_ID`,
`GOOGLE_PICKER_MOBILE_CLIENT_SECRET`. Callback URIs must match Google
Cloud Console character-for-character.

**Frontend landings:** `FRONTEND_URL=https://www.aibrooklyn.net`
(Picker postMessage origin for web sessions),
`FRONTEND_CONNECTIONS_REDIRECT=https://www.aibrooklyn.net`,
`FRONTEND_CONNECTIONS_REDIRECT_SPA=https://sea-turtle-app-vshwt.ondigitalocean.app/app/connections`,
`FRONTEND_CONNECTIONS_REDIRECT_MOBILE=brooklynai://connections/google`.
Leave `GOOGLE_LOGIN_URL` unset. `GOOGLE_LOGIN_SPA_URL` is retired —
delete it. `FRONTEND_API_BASE_URL` is local-only.

**Console gate (production):** `SPA_BASIC_AUTH_USER`,
`SPA_BASIC_AUTH_PASSWORD`.

**Scheduler:** `INTERNAL_SCHEDULER_TOKEN` (required; empty → 503),
`INTERNAL_SCHEDULER_BATCH_SIZE`, `INTERNAL_SCHEDULER_RATE_LIMIT`,
`INTERNAL_SCHEDULER_LOCK_SECONDS`,
`INTERNAL_SCHEDULER_STALE_RUNNING_MINUTES`.

**Mail (password reset):** `MAIL_MAILER` must be a real transport
(`smtp`/`ses`/`postmark`/`resend` — never `log` in production),
`MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`,
`MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`. Reset tuning
(defaults sane): `PASSWORD_RESET_CODE_LENGTH=6`,
`PASSWORD_RESET_CODE_TTL_MINUTES=15`, `PASSWORD_RESET_MAX_ATTEMPTS=5`,
forgot/reset rate limits.

**Pending-decision note:** `LOGIN_MASTER_PASSWORD` belongs to the
Batch-1 decision (see `07_AUTHENTICATION_ARCHITECTURE.md` §1). Do not
add or remove it until the owner decides.

## 7. Operations notes

- **Swagger:** docs are generated from annotations (75 operations).
  Either ship `storage/api-docs/api-docs.json` or run
  `php artisan l5-swagger:generate` after deploy.
- **Cache:** catalog projection is cached per locale — run
  `php artisan cache:clear` after deploys that change catalog/lang.
- **Secrets:** rotate Google client secrets if ever pasted outside
  the vault (done once 2026-12-05 — rotation advised). Update both
  `.env` files on rotation.
- **Console testers:** dedicated `has_bot_access` accounts; test data
  lives in production data. The console landing page makes only
  evidence-bounded claims (Forms/Sheets/Drive/Gmail verified live;
  Calendar/Docs/Analytics planned for v1).
