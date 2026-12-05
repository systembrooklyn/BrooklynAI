# 05 — UI/UX Contract

Status: ACCEPTED / REFERENCE
Version: 1.2.0 — updated 2026-12-05 (test runs, Picker, audiences
now implemented; supersedes v1.1.0).

## Purpose

The mobile UI has already been designed. Backend implementation must
support the existing product flow without redesigning the mobile
experience. The full screen-by-screen HTTP contract is
`docs/06_MOBILE_API_CONTRACT.md`; this document records the product
rules behind it.

## Automation flow (as built)

1. Automation landing page
2. Flows list
3. Create new flow
4. Select or connect an account
5. Configure trigger (Picker fields open the Google Picker)
6. Configure action(s) — variables are picked, never typed as code
7. Configure schedule where applicable
8. Test flow — Preview (resolves values, runs nothing), then Run Test
   (Latest / Sample / Custom; real actions, `trigger_source: test`)
9. Save and run flow — Validate gates activation; invalid flows show
   structured errors, not generic failures

## Account selection

A user may have multiple connected accounts for the same provider.
The UI must be able to display connected accounts, select a specific
account, and connect another account. The backend exposes connection
metadata safely (capabilities, `needs_reauth`, token expiry — never
tokens). Reconnecting upserts the same connection in place.

## Provider-agnostic rule

The backend must NOT model the Automation domain as Gmail-specific
(Gmail is send-only; it is one action among 58). Provider-specific
behavior belongs to Integrations. Connections represent external
accounts independently of workflows.

## Terminology

| UI | Backend |
|---|---|
| Flow | Workflow |
| Connected account | Connection |
| Trigger | Workflow Trigger |
| Action | Workflow Action / Step |

## UI preservation

Backend implementation must not invent alternative product flows when
the existing UI already establishes the intended user journey. Any API
contract required by the UI must support the existing screens and
future provider expansion. Catalog entries for unimplemented
integrations (Calendar, Docs; Analytics pending) render as planned —
the UI shows them, the backend rejects saving them
(`not_implemented`).

## Authentication flow

Three paths, one interchangeable Sanctum bearer token. Full detail:
`docs/07_AUTHENTICATION_ARCHITECTURE.md`.

- **Google:** app opens `/api/auth/google/redirect`; backend lands on
  `https://www.aibrooklyn.net?token=…`; the app intercepts and stores
  the token. `token=null` → "contact support" state (no bot access).
  `/account-deleted.html` → soft-deleted account.
- **Email/password:** `POST /api/login` → `{message, data: {token,
  user}}`; failure is one generic 401 — never distinguish unknown
  email from wrong password in the UI.
- **Password reset:** `POST /api/password/forgot` (always generic
  200) → 6-digit email code → `POST /api/password/reset` (generic
  422 on any failure; 429 = try again later). No token is issued;
  success returns the user to login and revokes other sessions. Send
  `Accept-Language` on `/forgot` so the email matches the user's
  language. Never cache the OTP in the app.

Logout: `POST /api/logout`. Deactivation: `POST
/api/account/deactivate` (soft delete).

## Picker in the UI

Fields with Picker metadata open the Google Picker (mobile: authorize
+ deeplink return `brooklynai://picker/result`). The picked resource
attaches server-side into workflow config; the UI displays the
resource name. A failed pick returns `status=failed` with an error
code — show a retry, keep the field unchanged.

## Localization

All `message`/`error` values and catalog labels localize via
`Accept-Language` (`en` / `ar`, fallback `en`). Detect error classes
by HTTP status and structured fields, never by the localized message
string. Never send `X-Locale` or `?locale=`.
