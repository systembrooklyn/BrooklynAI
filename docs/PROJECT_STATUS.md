# BrooklynAI — Project Status

**Updated:** 2026-12-05. One-page truth: where the project stands,
what is proven, what is open. Update this file whenever a checkpoint
moves.

---

## Checkpoints

| Checkpoint | Definition | State |
|---|---|---|
| **Checkpoint 1** | Forms trigger → Gmail to respondent, live | ✅ Passed 2026-12-01 (executions 2–3, poll). Inbox confirmations for both respondent addresses still owed |
| **Checkpoint 2** | Drive + Sheets + Gmail + Forms + Picker closed with full E2E | 🔄 Gate 1 passed live 2026-12-05 (execution #12). Remainder tests listed below |
| **V1** | Calendar + Analytics + Docs closed | ⏳ Not started (catalog honesty fix for Analytics pending decision) |

## Proven (with evidence)

- **Live poll E2E:** Forms → Sheets → Gmail → Drive, execution #12,
  2026-12-05 17:21 Cairo. All four outputs verified.
- **Test runs:** Latest/Sample/Custom; `TestRunWorkflowTest` 8 tests /
  55 assertions green; strategy regressions 39 / 259 green.
- **Picker:** web attach, mobile server chain (start → pick → callback
  → verify → deeplink → attach), console (`spa`) platform — all
  verified locally 2026-12-05.
- **Audience routing (Option B):** console Google sign-in returns to
  `/app`, connections return with toast, Picker attaches; website
  flows unchanged. Test suites: GoogleAuth 13 passed, PlatformTest 11,
  PickerPlatformSeparationTest 15, SpaBasicAuthTest 5. Swagger
  generates 75 operations.
- **Scopes:** allowlist-clean connections; Sheets clients request
  `drive.file` only (grep-verified 2026-12-05).
- **Console:** EN/AR + RTL, slot-based array fields, caret-accurate
  variable insertion, landing page. Dictionary parity 453/453.

## Open decisions (owner)

1. **Analytics honesty fix** — set `implemented: false` on the 5
   Analytics actions until handlers exist. Prepared 2026-12-02,
   awaiting yes/no.
2. **Batch-1 register behaviour** — create-only (409 on existing
   email) vs old update behaviour. Swagger annotation follows this.
3. **Facebook routes in Swagger** — annotate the 6 routes or formally
   exclude them.
4. **Bootstrap guest-redirect fix** — unauthenticated non-JSON API
   calls currently 500; fix returns JSON 401. Prepared, awaiting
   go-ahead.
5. **Production tick budget** — executions run inline in the tick
   request; decide queueing before heavy production load.

## Checkpoint-2 remainder

- [ ] Drive trigger test, Sheets trigger test
- [ ] Gmail distinct CC/BCC + HTML variants
- [ ] Activating with an empty Picker field fails validation
- [ ] Picker Drive folder/file attach evidence
- [ ] Reconnect upsert evidence
- [ ] `needs_reauth` logic/test check (never revoke a real token)
- [ ] Checkpoint-1 inbox confirmations (both addresses)
- [ ] Performance/loader runtime proof (fresh API Activity export)
- [ ] Editor step-delete retest (actual deletion + toast)
- [ ] Final API Activity export at freeze

## Deployment state

- Production runs the pre-Option-B build until the 2026-12-05 push
  lands. Push includes: all backend work since Phase 3, the `/app`
  test console, migrations (Picker `resource_type`, sheet snapshots),
  EN/AR language files, Swagger (75 ops).
- After push: `migrate` → SPA env vars → `optimize:clear` → verify
  website first, then test view (see 01_ARCHITECTURE_V4.md §8).
- Google Cloud Console redirect URIs cleaned to the 6 required
  (2026-12-05). Client secrets were pasted in chat once — rotation
  advised.

## Working agreements

- Backend is the mission; the `/app` console is test/view only and
  must not change API shapes.
- Google scopes stay on the strict allowlist; Forms stays
  `drive.file`-only unless a real failure proves otherwise.
- Status language: untested work is "set up, not tested" — local
  PHPUnit/screenshots/exports are the proof.
- API changes update Swagger + `06_MOBILE_API_CONTRACT.md` together.
