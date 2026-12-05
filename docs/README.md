# BrooklynAI Docs

| File | What it is | Read it when |
|---|---|---|
| `00_MASTER_PROMPT.md` | Standing instructions & guardrails for engineers/agents | Before changing anything |
| `PROJECT_STATUS.md` | Current state: checkpoints, evidence, open decisions | You want to know where the project stands |
| `01_ARCHITECTURE_V4.md` | Architecture baseline: modules, engine rules, audiences, env map, deployment | You are changing backend structure or deploying |
| `GOOGLE_INTEGRATIONS_MASTER_PLAN.md` | Integration reference: status matrix, scopes, Picker, execution | You are working on a Google integration |
| `03_ARCHITECTURE_DECISIONS.md` + `ADR-028.md` | Locked decision log (ADR-028 = module ownership) | You are about to contradict a past decision |
| `05_UI_UX_CONTRACT.md` | Product rules behind the mobile UI | You are shaping a user-facing flow |
| `06_MOBILE_API_CONTRACT.md` | Mobile developer guide: screen-by-screen API contract, zero-inference | You are building or changing the mobile app |
| `07_AUTHENTICATION_ARCHITECTURE.md` | Auth surface: login, Google audiences, reset, tokens | You are touching authentication |
| `08_DEPLOYMENT.md` | Production operations: deploy checklist, scheduler clock, env | You are deploying or operating production |

Rules:
- `PROJECT_STATUS.md` is updated whenever a checkpoint moves.
- API behaviour changes update Swagger annotations and
  `06_MOBILE_API_CONTRACT.md` in the same change.
- Superseded documents are deleted, not left to rot (history lives in
  git). Removed 2026-12-05 on this rule: `PHASE_3_CLOSURE_TRACKER.md`,
  `02_IMPLEMENTATION_STATE.md`, `04_PHASE_GATES.md` — their facts live
  in `PROJECT_STATUS.md` and the integration reference.
- ADRs are never edited retroactively; a changed decision gets a
  supersession note (see the appendix in
  `03_ARCHITECTURE_DECISIONS.md`).
