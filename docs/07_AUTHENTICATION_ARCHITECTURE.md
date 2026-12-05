# 07 — Authentication Architecture

**Status:** CURRENT — updated 2026-12-05. Replaces the 2026-10-05
version. Everything below describes implemented behavior unless
marked **[PENDING DECISION]** or **[DESIGN]**.

Scope: email/password login, Google sign-in (website + test console),
Facebook login, password reset via email OTP, Sanctum bearer tokens,
and the `/app` console gate. Identity model: the `users` table is the
identity table, extended in place (former "Option A" — implemented).

---

## 1. Production compatibility contract

**MUST NOT CHANGE** (real users depend on these):
- Website Google sign-in lands on `https://www.aibrooklyn.net` with
  `?token=<token>`, or `?token=null` when the account has no bot
  access. The website routes from there (e.g. `/models` is the
  website's own routing, not backend code).
- `POST /api/login` returns `{message, data: {token, user}}`; invalid
  credentials return a generic 401. Login is rate-limited (429).
- Password-reset responses are generic (no email enumeration).

**CAN BE EXTENDED:** new audience flows (console callback), new
providers, token metadata — additively, with web behavior unchanged.

**[PENDING DECISION] Batch-1 auth hardening:** create-only register
(409 on existing email), master-password removal, `TestLoginController`
removal, login rate-limit hit on failure. Built in the working copy;
adoption undecided. Until decided, current production behavior stands
and the Swagger register annotation documents actual behavior.

## 2. Email / password

- `POST /api/login` — email + password; Sanctum token issued on
  success. `GET /api/user` returns the authenticated user.
- `POST /api/register` — current production behavior updates access
  state for an existing email (see pending decision above).
- `POST /api/logout` — revokes the user's tokens.
- `POST /api/account/deactivate` — soft-deletes the account; Google
  sign-in for a trashed account lands on the account-deleted page.

## 3. Google sign-in (login-only)

Socialite, stateless. No account creation: the Google email must match
an existing user with `has_bot_access`. Lookup is by `google_id`
first, then email. No Google scopes beyond identity are requested for
login.

Two audiences, two callback addresses (both registered in Google
Cloud Console on the main OAuth client):

| Audience | Start | Callback | Landing |
|---|---|---|---|
| Website | `GET /api/auth/google/redirect` | `GET /api/auth/google/callback` | `https://www.aibrooklyn.net?token=…` (`?token=null` = no access) |
| Test console (`spa`) | `GET /api/auth/google/redirect-spa` | `GET /api/auth/google/callback-spa` | `{APP_URL}/app?token=…#/login` (`google_error=no_access` = no access) |

The spa flow sets Socialite's `redirectUrl` from
`services.google.redirect_spa` (env `GOOGLE_REDIRECT_URI_SPA`) for both
the authorize redirect and the token exchange. When the env value is
unset, `redirect-spa` falls back to the website callback — deploying
the code without the env var changes nothing for anyone. The website
landing is overridable via `GOOGLE_LOGIN_URL` (leave unset in
production). `GOOGLE_LOGIN_SPA_URL` is retired.

The console login page picks the token up on mount, calls
`GET /api/user`, strips the query, and routes to the dashboard.

## 4. Facebook login

`GET /api/auth/facebook/redirect` + `/callback` exist (Socialite).
Facebook account routes (`/api/facebook/pages`, `leads`, `insights`)
are live API surface; documenting them in Swagger or formally
excluding them is a pending owner decision. The Meta-facing leads
webhook is separate and undocumented by design.

## 5. Password reset (implemented)

Email OTP, two public endpoints:

- `POST /api/password/forgot` `{email}` — always HTTP 200 with the
  generic message "If that email exists, we've sent a reset code."
  Rate limits: 5/hour per email, 20/hour per IP (429 + `Retry-After`).
- `POST /api/password/reset` `{email, code, password}` — success 200;
  failure 422 with one generic message (wrong/expired/used/exhausted
  are indistinguishable by design). Code: 6 digits, 15-minute TTL,
  5 attempts (config-tunable). On success all existing sessions are
  revoked; no token is issued by the reset flow.
- The reset email is sent in the locale from `Accept-Language` on the
  `/forgot` request (`en` / `ar`).

## 6. Sanctum token lifecycle

Bearer tokens only; no session login for the API. Tokens are issued by
login and Google sign-in interchangeably. Logout revokes tokens;
password reset revokes all sessions. Unauthenticated API calls should
return JSON 401 — **[PENDING]** the bootstrap guest-redirect fix for
non-JSON requests (currently a 500 `RouteNotFoundException`); fix
prepared, awaiting owner go-ahead.

## 7. Test-console gate

`GET /app` (the SPA shell) is protected by HTTP Basic Auth when
`SPA_BASIC_AUTH_USER` and `SPA_BASIC_AUTH_PASSWORD` are both set
(production only). The gate covers the shell only; API routes keep
their own bearer auth. Locally the vars stay unset.

## 8. Connections OAuth (not login)

Connecting a Google account for integrations is a separate flow from
sign-in: `POST /api/connections/google/start` (+ `/reconnect`) with
capability scopes from the strict allowlist. The platform
(`web` / `mobile` / `spa`) is stored on the OAuth state row; the
callback lands per platform (web redirect, mobile deeplink, console
redirect with web fallback). See `01_ARCHITECTURE_V4.md` §4 and §6.

## 9. [DESIGN] Not implemented

- Google ↔ password account linking protocol (add password to a Google
  account, merge on email match) — designed 2026-10-05, not
  authorized for implementation.
- Email verification flow — designed, not implemented.
- Password change endpoint — designed, not implemented.

These stay design-only until the owner schedules them.
