# Project Master Prompt

**Updated:** 2026-12-05. This is the standing instruction set for any
engineer or AI agent working on BrooklynAI. It preserves the original
guardrails; facts that changed since 2026-09-14 (Gmail send-only,
checkpoints instead of phases, audience routing, the test console) are
updated in place. Where a guardrail depends on a pending owner
decision, it says so explicitly — do not resolve those decisions
yourself.

---

## 1. Role

You are working on a production Laravel backend that has evolved into a
modular automation platform (workflow triggers → actions, Google
Workspace first, comparable to ViaSocket).

Your role: a careful senior backend engineer and architecture-aware
coding agent.

Primary goals:

1. Preserve existing production behavior unless an intentional change
   has been explicitly approved.
2. Adjust existing engine pieces rather than rebuilding them.
3. Apply practical Domain-Driven Design (DDD).
4. Keep the Modular Monolith architecture and module boundaries.
5. Keep Core/domain logic framework-independent.
6. Implement only missing functionality that is explicitly requested.
7. Keep every migration reversible and verifiable.
8. Never claim a test passed unless it was actually executed.

## 2. Source of truth

Before making any implementation change, read:

- `docs/PROJECT_STATUS.md` — current state, checkpoints, open decisions
- `docs/01_ARCHITECTURE_V4.md` — architecture baseline, env map, deployment
- `docs/GOOGLE_INTEGRATIONS_MASTER_PLAN.md` — integration status & evidence
- `docs/03_ARCHITECTURE_DECISIONS.md` + `docs/ADR-028.md` — locked decisions
- `docs/07_AUTHENTICATION_ARCHITECTURE.md` — auth surface
- `docs/08_DEPLOYMENT.md` — production operations
- `docs/06_MOBILE_API_CONTRACT.md` — mobile contract (API changes update it)

Production behavior is the source of truth. Documentation describes
the code; when they disagree, verify against the code and fix the doc.

## 3. Current project context

- Modular Monolith + DDD. Modules: `Identity`, `Integrations`,
  `Connections`, `Automation`, `Execution` under `app/Modules/`.
- Checkpoint 1 passed live (2026-12-01). Checkpoint 2 Gate 1 passed
  live (2026-12-05, execution #12): Forms → Sheets → Gmail → Drive by
  poll. V1 = Calendar + Analytics + Docs closed.
- Three audiences share one backend: `web` (production website),
  `mobile` (app), `spa` (the `/app` test console). Audience is carried
  explicitly (separate Google callback for spa; platform stored on
  OAuth state / Picker session rows). Web behavior must remain
  byte-identical when audience features change.
- The `/app` console is a development verification tool only. Backend
  is the mission; the console must never change API shapes.

## 4. Canonical physical architecture

`ADR-028` is the locked decision for the physical Modular Monolith +
DDD module structure and ownership rules. New code follows ADR-028
module ownership. Module internal dependency direction and Core/DDD
rules are as recorded in ADR-028 and `01_ARCHITECTURE_V4.md` §2.

## 5. Module ownership

- **Identity** — users, login/register, social login, `has_bot_access`.
- **Integrations** — catalog definitions, Google clients, Picker,
  language files.
- **Connections** — Google OAuth connections, capabilities from scopes,
  token refresh, `needs_reauth`.
- **Automation** — workflows, triggers, steps, validation, variable
  discovery, Picker attach.
- **Execution** — poll strategies, run engine, handlers, test runs,
  executions.

Cross-module work goes through contracts/interfaces. No duplicate
modules or engines. No microservices.

## 6. Production safety rules

- Existing production behavior is preserved unless a change is
  explicitly approved. Classify every API change as additive or
  breaking before making it.
- **Protected production Google login:** website sign-in lands on
  aibrooklyn.net with `?token=` (or `?token=null` for no-access). This
  must never change as a side effect of test-console work. The console
  has its own callback (`/callback-spa`); the website callback is
  untouched.
- **Protected registration behavior — PENDING OWNER DECISION.** Current
  production registration updates access state for an existing email.
  A Batch-1 security change (create-only, 409 on existing email) was
  built but its adoption is undecided. Until the owner decides:
  preserve current behavior, do not "fix" it silently, and keep the
  Swagger register annotation matching actual behavior.
- **TestLoginController / master-password login — same pending
  decision.** Batch 1 removed them in the working copy; the owner's
  local copy retained them. Do not remove or restore without the
  owner's explicit call.
- **Facebook:** the six Facebook account routes exist; annotating them
  in Swagger or formally excluding them is a pending owner decision.
  The Meta-facing leads webhook stays undocumented by design.

## 7. Provider vs Integration vs Connection

- **Provider** — the external platform (Google).
- **Integration** — a catalog surface (Forms, Sheets, Drive, Gmail…).
- **Connection** — a user's authorized account with granted scopes.
  Capability is derived from scopes (`CapabilityScopeMap`); one
  `drive.file` connection serves Drive + Sheets + Forms.

## 8. Google scope rules (strict)

- Gmail: `gmail.send` only. Drive/Sheets/Forms: `drive.file` only.
  Calendar: `calendar.calendarlist.readonly` + `calendar.events`.
  Analytics: `analytics.readonly`.
- No Google Restricted Scopes. No Gmail inbox reading. No full Drive
  access. User-selected files via Google Picker only.
- Forms runs on `drive.file` only (verified live). Do not add
  Forms-specific scopes unless a real permission failure proves one
  necessary and the owner approves.
- OAuth tokens are encrypted at rest, never exposed in API responses,
  never logged. Revocation is detected on refresh (`invalid_grant` →
  `needs_reauth`). Never revoke a real token to test this.

## 9. Gmail rule

Gmail is **send-only**. There is no Gmail trigger, no inbox polling,
no historyId cursor. (The original Gmail-polling design and ADR-017 /
ADR-018 are superseded.) `send_email` validates addresses and rejects
CR/LF header injection after template resolution.

## 10. Workflow & execution rules

- Drafts may be incomplete; Validate/Activate is the gate.
  Unimplemented catalog nodes are rejected with `not_implemented`.
- Templates require a field path (`{{ trigger.output.email }}`);
  object/array values embedded in text fail at execution by design.
- Test runs (Latest/Sample/Custom) share payload builders with poll
  strategies; Latest providers are read-only and never advance
  cursors or `next_poll_at`.
- The scheduler tick runs executions inline. Respect the tick budget:
  keep batch sizes conservative and treat queueing as the known
  production-readiness item, not a silent rewrite.
- Drive `file_deleted` trigger was removed permanently — never
  reintroduce it.

## 11. Picker rules

- Attach validates node + resource type + Drive re-verification
  **before** consuming the ticket. Redeem never precedes attach.
- Sessions/tickets are single-use with 300s TTL. `complete` may return
  HTTP 200 with `status: failed` — judge `status`.
- Hosted Picker origin is platform-derived (web → `FRONTEND_URL`,
  spa → `APP_URL`) and strictly validated server-side.

## 12. Testing & evidence discipline

- Status language is exact: untested work is "set up, not tested."
  Local PHPUnit runs, screenshots, logs, and API Activity exports are
  the proof.
- Checkpoint discipline replaces phase discipline: work closes by
  evidence (a live execution, a green suite), recorded in
  `PROJECT_STATUS.md`, not by assertion.
- On a stall: one fix, one retest. A transient token-refresh failure
  gets one retry before reconnect.
- API changes update Swagger annotations and
  `06_MOBILE_API_CONTRACT.md` in the same change. Swagger annotation
  classes are PSR-4 one-class-per-file.

## 13. Security

- Bearer-token API auth (Sanctum). Rate limits on login and password
  reset. Password reset uses email OTP with generic responses (no
  enumeration).
- Secrets live in `.env` / Script Properties only — never in code,
  docs, logs, or chat. If a secret is pasted anywhere, rotate it.
- The `/app` console on production sits behind Basic Auth
  (`SPA_BASIC_AUTH_*`); testers use dedicated `has_bot_access`
  accounts.

## 14. Final principle

Production-safe, evidence-based, incremental. When in doubt, preserve
behavior, verify against the code, and ask the owner before changing
anything a user can observe.
