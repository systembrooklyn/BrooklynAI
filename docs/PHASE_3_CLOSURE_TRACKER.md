# Phase 3 Closure Tracker

**Status:** Merged to master — internal code/security review and targeted verification closed; production and mobile E2E verification pending

**Last Updated:** 2026-11-22  

**Scope:** Close Phase 3 (Google Drive + Hosted Picker) safely, with every change documented in this file.

This tracker records the current Phase 3 closure state. It is independent of `docs/02_IMPLEMENTATION_STATE.md`, which is outdated and explicitly excluded from this work.

---

## A. Purpose and Scope

Track the remaining work required to close and merge Phase 3 into `master`:

1. Phase A1 — Resolver OAuth error classification.

2. Phase A2 — Google Drive 403 rate-limit error classification.

3. Phase A3 — `DriveUploadFileHandler` canonical-path ownership fix.

4. Phase B — Hosted Picker backend and Blade implementation.

5. Phase C — Mobile API contract documentation update.

6. Phase D — Final security review and regression testing.

7. Phase E — Phase 3 merge into `master`, only after explicit approval.

Do not modify `docs/02_IMPLEMENTATION_STATE.md`.

Existing project planning documents are not automatically authoritative. Verify implementation details against current code and the latest approved decisions.

---

## B. Current Git State

### B.1 Latest verified state

Based on the project owner's command output:

- Branch: `feature/phase-3-google-drive-picker`

- HEAD: `9219a2b`

- Commit: `Implement hosted Google Drive Picker`

- Latest commit contains 42 files changed, 2747 insertions, 3 deletions.

- No tracked modifications were reported after the commit.

- Several unrelated/untracked files remain in the working tree. They were intentionally excluded from the commit.

Untracked items reported:

- `.rooignore`

- `Modelfile/`

- `docs/PHASE_3_CLOSURE_TRACKER.md`

- `phase3-additional-9-files.txt`

- `phase3-all-27-files.txt`

- `picker_dump.txt`

- `picker_http_review.txt`

- `project-structure.txt`

The working tree must therefore NOT be described as clean.

Branch divergence from `origin` has not been freshly verified. Do not invent an ahead/behind count.

### B.1.1 Post-merge state — verified 2026-11-22

The following events supersede the earlier pre-merge snapshot in B.1 and the old pending statements in sections C, E, and F:

- Hosted Picker API contract appended to docs/06_MOBILE_API_CONTRACT.md in a separate documentation commit.
- Documentation commit: 8b0e369 — Document hosted Google Drive Picker API.
- Feature branch feature/phase-3-google-drive-picker pushed to origin.
- Feature branch merged into master using a no-fast-forward merge.
- Merge commit: 8baaa1d — Merge Phase 3 Google Drive Picker.
- master pushed successfully to origin/master.
- Working-tree state after merge has not been freshly re-verified here. Do not describe it as clean without a new git status result.
- Previously listed untracked files were intentionally excluded. Do not delete or stage them without review.

### B.1.2 Migration execution — local environment

The project owner supplied command output confirming:

- php artisan migrate:status showed these three Picker migrations as [1] Ran:
    - 2026_11_17_000001_create_picker_sessions_table.php
    - 2026_11_17_000002_create_picker_tickets_table.php
    - 2026_11_17_000003_create_picker_mobile_returns_table.php
- The owner then ran php artisan migrate; Laravel returned INFO Nothing to migrate.
  This confirms the migrations are already applied in the database/environment where those commands were run. It does not establish that production has been migrated.

### B.2 Relevant commits

| Commit | Description | Status |

|---|---|---|

| `6cc47b0` | Fix password reset failed-attempt tracking | Previously recorded |

| `68faec0` | Phase A1 — OAuth refresh error classification | Completed |

| A2 amended commit | Phase A2 — Drive 403 rate-limit classification | Completed; exact hash not recorded here |

| `17cac8e` | Phase A3 — canonical-path ownership fix | Completed |

| `9219a2b` | Implement hosted Google Drive Picker | Completed |

Do not guess the missing A2 commit hash. Retrieve it from Git history when needed.

### B.3 Test results

Current verified results supplied by the project owner (2026-11-22):

PickerFlowTest:

- Command: php artisan test tests/Feature/Integrations/Picker/PickerFlowTest.php
- 26 passed
- 54 assertions
- 0 failures

Integrations feature suite:

- Command: php artisan test tests/Feature/Integrations
- 255 passed
- 5 skipped
- 673 assertions
- 0 failures

The 5 skipped tests relate to intentionally disabled Gmail restricted-scope functionality.

Earlier Picker test run:

- 48 passed
- 142 assertions

The full project test suite was not run and remains unverified.

### B.4 Test database safety

A previous test execution caused the project's MySQL data to be erased. This must be treated as a serious safety incident.

The following safeguards were added and committed in `9219a2b`:

- PHPUnit forces `DB_CONNECTION=sqlite`.

- PHPUnit forces `DB_DATABASE=:memory:`.

- `tests/TestCase.php` aborts if `bootstrap/cache/config.php` exists.

- `tests/TestCase.php` aborts if the resolved database configuration is not SQLite in-memory or if the SQLite connection has a non-null URL.

These protections must remain in place.

Never run tests against the production or development MySQL database. Do not remove or weaken these safeguards without explicit approval and a verified alternative.

---

## C. Approved Architecture and Decisions

### C.1 Hosted Picker architecture

- Laravel-hosted Picker using Blade and Google Picker JavaScript.

- Web frontend and mobile clients use the hosted backend Picker page.

- Mobile returns through `brooklynai://picker/result`.

- Successful deep links carry a short-lived, single-use ticket.

- Failure deep links carry an error status/code.

- Trusted file metadata and file IDs are not accepted from the client as authoritative.

- The backend obtains and verifies file metadata through Google Drive before issuing a ticket.

- Mobile redeems the ticket through an authenticated API endpoint.

- Picker session, ticket, and mobile return tokens are hashed at rest.

- Raw mobile return ticket material is encrypted at rest.

- Picker access tokens are transient and are not persisted in Picker tables.

- The existing persistent Google connection is used to verify the selected file.

- The existing Google connection OAuth flow is not replaced.

- `drive.file` is the intended Picker scope.

- No Restricted Drive scopes are introduced.

- No changes to unrelated Drive workflow handlers are part of Hosted Picker implementation.

### C.2 Picker persistence

Implemented tables:

1. `picker_sessions`

   - User ownership

   - Hashed nonce

   - Platform

   - Consumption timestamp

   - Expiry timestamp

2. `picker_tickets`

   - User ownership

   - Hashed opaque ticket

   - Verified file metadata

   - Consumption timestamp

   - Expiry timestamp

3. `picker_mobile_returns`

   - User ownership

   - Hashed return token

   - Success/failure status

   - Optional Picker ticket reference

   - Encrypted raw ticket where applicable

   - Error code

   - Consumption timestamp

   - Expiry timestamp

TTL decisions:

- Picker sessions: 300 seconds.

- Picker tickets: 300 seconds.

- Mobile return tokens: 60 seconds.

### C.3 Actual implemented API routes

The implementation uses these routes. Phase C documentation must be reconciled against these actual routes rather than the outdated route names previously listed in this tracker.

| Method | Route | Authentication / protection |

|---|---|---|

| POST | `/api/picker/start` | Sanctum |

| GET | `/picker/hosted` | Short-lived session state |

| POST | `/api/picker/complete` | Session state + Origin validation |

| GET | `/api/picker/mobile/callback` | OAuth state |

| GET | `/picker/mobile/return` | One-time return token |

| POST | `/api/picker/redeem` | Sanctum |

The exact request/response schemas must be taken from the current Requests, Controllers, Actions, and tests.

Do not document the old proposed routes (`/api/picker/sessions`, `/api/picker/credentials`, `/api/picker/callback`, `/api/picker/results`) as implemented endpoints.

### C.4 Frontend and backend origins

Production origins recorded during implementation:

- Frontend: `https://www.aibrooklyn.net`

- Backend: `https://sea-turtle-app-vshwt.ondigitalocean.app`

`FRONTEND_URL` is configured for the frontend `postMessage` target.

The complete endpoint validates the backend request Origin against `config('app.url')`. Do not interchange the frontend and backend origins.

### C.5 Mobile OAuth

- Separate mobile Picker OAuth client configuration.

- `drive.file` scope only.

- `prompt=consent`.

- `access_type=online`.

- `trigger_onepick=true`.

- Transient access token is used only for the OAuth callback flow and is not stored.

- The selected file is verified using the user's existing persistent Google connection.

The current implementation uses a Web application OAuth client with a backend HTTPS callback. Any change to this model requires a separate technical decision.

---

## D. Execution Roadmap

### A1 — Resolver OAuth error classification

**Status:** Completed

Objective:

- Classify structured OAuth refresh errors.

- `invalid_grant` → reauthentication required.

- `invalid_client` → configuration error.

- Network, timeout, and 5xx failures remain transient.

Tests:

- 6 passed, 10 assertions.

- Observed result recorded on 2026-11-15.

Commit:

- `68faec0`

### A2 — Google Drive 403 rate-limit classification

**Status:** Completed

Objective:

- Classify structured 403 reasons `rateLimitExceeded` and `userRateLimitExceeded` as transient.

- Other 403 reasons, empty error lists, and 404 remain permanent.

- 429 and 5xx remain transient.

Implementation uses structured Google API error details and fails closed for unrecognized reasons.

Tests:

- 9 passed, 9 assertions after correcting the test constructor.

Commit:

- Exact amended hash still needs to be retrieved from Git history.

### A3 — DriveUploadFileHandler canonical-path ownership fix

**Status:** Completed

Objective:

- Prevent cross-user file reads through workflow-configured `storage_path`.

Implementation:

- Canonical path validation using `realpath()`.

- File existence/type checks.

- User-subtree ownership validation.

- Windows case-insensitive path handling.

- Read bytes from the validated canonical path.

Tests:

- 6 passed / 2 skipped, 11 assertions on Windows.

- Existing handler tests: 4 passed, 13 assertions.

Commit:

- `17cac8e`

Residual risks:

- TOCTOU between canonical path validation and file reading.

- Hardlinks inside the user's subtree.

- Windows 8.3 short-name aliases not exhaustively verified.

These were documented as residual risks, not silently treated as resolved.

### B — Hosted Picker backend and Blade implementation

**Status:** Completed and committed

Commit:

- `9219a2b — Implement hosted Google Drive Picker`

Files:

- 42 files changed.

- 2747 insertions.

- 3 deletions.

Implementation includes:

- Three Picker persistence migrations.

- Picker entities and repositories.

- Eloquent models and repositories.

- Session, ticket, and mobile-return actions.

- Picker API and hosted controllers.

- Mobile OAuth callback and return controllers.

- Origin validation middleware.

- Blade hosted Picker, error, and deep-link views.

- Service provider bindings.

- API routes and configuration.

- Picker feature tests.

- Test database safety protections.

Tests:

- Picker flow: 26 passed, 49 assertions.

- Integrations feature suite: 233 passed, 5 skipped, 580 assertions.

- No failures in either reported run.

Commit was created on:

- `feature/phase-3-google-drive-picker`

No push or merge was performed.

### C — Mobile API contract documentation update

**Status:** Completed — documentation committed

Completion evidence:

- Hosted Picker documentation appended as section # 15. Hosted Google Drive Picker.
- Documentation commit: 8b0e369.
- Included in merge commit 8baaa1d.
- The update was appended; existing contract content was not intentionally removed.
  Objective:

Update `docs/06_MOBILE_API_CONTRACT.md` to reflect the actual implemented Hosted Picker contract.

Required work:

1. Inspect the current documentation and identify outdated Picker endpoint descriptions.

2. Inspect current Controllers, Form Requests, Actions, and feature tests.

3. Document the actual routes:

   - `POST /api/picker/start`

   - `GET /picker/hosted`

   - `POST /api/picker/complete`

   - `GET /api/picker/mobile/callback`

   - `GET /picker/mobile/return`

   - `POST /api/picker/redeem`

4. Document authentication requirements and short-lived state/return-token behavior.

5. Document successful and failed deep-link return formats.

6. Document ticket redemption, ownership, expiration, and single-use behavior.

7. Document mobile integration requirements and cancellation behavior.

8. Verify all request/response examples against the actual implementation.

Constraints:

- Documentation must not invent endpoint fields or response schemas.

- Do not change backend implementation merely to match outdated documentation.

- Do not modify `docs/02_IMPLEMENTATION_STATE.md`.

- Keep this as a separate documentation commit.

### D — Final security review and regression testing

Status: Completed — internal code/security review and targeted regression verification closed.

Completed:

- Picker session, ticket, and mobile return security review.
- Ownership and atomic consumption review.
- OAuth callback and transient token handling review.
- Origin validation and response-header review.
- Blade implementation review.
- Added no-store, no-cache, Pragma, and Referrer-Policy headers to the mobile OAuth callback redirect.
- Updated deep-link JavaScript to use Js::from($deepLink).
- Targeted PickerFlowTest: 26 passed, 54 assertions.
- Integrations feature suite: 255 passed, 5 skipped, 673 assertions.

Accepted/documented residual risks:

- TOCTOU between canonical path validation and file reading.
- Hardlinks inside the user's subtree.
- Windows 8.3 short-name aliases not exhaustively verified.

Not completed:

- Full project test suite was not run.
- Production configuration and deployment verification remain pending.
- Mobile end-to-end verification remains pending.

### E — Phase 3 merge into master

**Status:** Completed — merged and pushed to master

Completion evidence:

- Feature branch push completed.
- Merge completed on master.
- Merge commit: 8baaa1d.
- git push origin master completed successfully.
- Merge was explicitly approved by the project owner.
  Objective:

Merge `feature/phase-3-google-drive-picker` into `master`.

Prerequisites:

- Phase C documentation committed.

- Phase D security review completed.

- Full regression test results reviewed.

- Branch history and working tree reviewed.

- Project owner explicitly approves the merge.

Constraints:

- No autonomous push.

- No autonomous merge.

- Do not begin Phase 4 before Phase 3 is closed and merged into `master`.

---

## E. Outstanding Information and External Verification

1. **A2 amended commit hash:** retrieve from Git history.

2. **Git branch divergence:** verify current ahead/behind state before merge.

3. **Google Cloud project configuration:** project number recorded as `454207840753`; external configuration must still be verified by the project owner.

4. **Google Picker API and Drive API:** confirm enabled in the intended Google Cloud project.

5. **API key restrictions:** verify HTTP referrer and API restrictions.

6. **OAuth client configuration:** verify project membership and redirect URI configuration.

7. **Consent screen:** verify declared `drive.file` scope and deployment status.

8. **Mobile integration:** confirm deep-link registration, URI collision absence, and ticket handling in the mobile application.

9. **Deployment environment:** verify required environment variables and configuration cache behavior in the actual deployment environment.

These items must be classified as verified, pending, or not applicable based on evidence. Do not assume they are complete merely because backend implementation and local tests passed.

---

### E.1 Current closure status

- Implementation and documentation: merged to master.
- Local database migrations: confirmed applied in the environment used by the project owner.
- Full regression suite: not run during the merge sequence; remains pending and requires explicit approval.
- Final security review: not evidenced as fully completed; remaining review items in section D must be closed or explicitly accepted.
- Production deployment and production migrations: not confirmed.
- Mobile end-to-end verification: not confirmed by evidence in this tracker.

## F. Resume Instructions

Last completed steps:

- Phase B — Hosted Picker implementation committed at 9219a2b.
- Phase C — Mobile API contract documentation committed at 8b0e369.
- Phase E — feature branch merged into master and pushed; merge commit 8baaa1d.
- Local Picker migrations confirmed applied by migrate:status; subsequent php artisan migrate returned Nothing to migrate.

Current branch at the time of the last recorded operation:

- master

Next actions:

1. Re-check Git state (git status, git log -1 --oneline, and branch tracking) and record the actual output.
2. Complete the remaining targeted security review in section D, recording evidence and any accepted residual risks.
3. Do not run the full test suite unless the project owner explicitly approves it. If approved, first verify the committed SQLite in-memory safeguards and capture actual command output.
4. Verify production environment configuration and migrations separately during deployment.
5. Confirm mobile deep-link registration and end-to-end Picker behavior in the actual mobile app before declaring operational closure.
   Do not:

- Start Phase 4 until Phase 3 closure criteria are satisfied.
- Push or merge further changes without approval.
- Modify docs/02_IMPLEMENTATION_STATE.md.
- Delete or stage unrelated untracked files.
- Run tests against MySQL.
- Treat local migration status as proof that production migrations have run.
- Treat old documentation as authoritative when it conflicts with current code and approved decisions.

## G. Evidence and Change Tracking Rules

- Test results are recorded only after the project owner supplies actual command output.

- Historical test results must be clearly distinguished from newly observed results.

- Commit hashes are recorded only when verified from Git output.

- Documentation must match actual code and tests.

- Unresolved risks must remain visible until explicitly addressed or accepted.

- Every Phase 3 closure change must be recorded here.
  H. Update Log
  2026-11-22 — Final internal security review and targeted verification closed

- Added Cache-Control, Pragma, and Referrer-Policy headers to the mobile OAuth callback redirect.
- Updated deep-link JavaScript to use Js::from($deepLink).
- Corrected PickerFlowTest assertions to verify headers on the callback redirect response.
- PickerFlowTest: 26 passed, 54 assertions, 0 failures.
- Integrations feature suite: 255 passed, 5 skipped, 673 assertions, 0 failures.
- Confirmed internal Picker code/security review closed.
- Full project test suite intentionally not run.
- Production configuration, deployment, migrations, and mobile E2E verification remain pending.

## Final Internal Verification — 2026-11-22

Status: Internal Code & Test Review Closed

### Security Hardening

- Added `Cache-Control: no-store, no-cache, must-revalidate, max-age=0`
  to the mobile OAuth callback redirect response.
- Added `Pragma: no-cache`.
- Added `Referrer-Policy: no-referrer`.
- Updated deep-link redirect JavaScript to use `Js::from($deepLink)`
  instead of direct string interpolation.

### Verification Results

- Integrations feature tests: 255 passed, 5 skipped, 673 assertions.
- PickerFlowTest: 26 passed, 54 assertions.
- Earlier Picker test run: 48 passed, 142 assertions.
- The 5 skipped tests are the intentionally disabled
  Gmail restricted-scope tests.
- No failures in the completed test runs.

### Closure Decision

- Internal Picker security review: CLOSED.
- Internal code verification: CLOSED.
- Internal targeted test verification: PASSED.
- Full project test suite: Not run.
- Production deployment and Google Cloud configuration:
  NOT VERIFIED; remain pending.

No production deployment or migration execution is implied by this closure.
