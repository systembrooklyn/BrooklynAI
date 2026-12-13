<?php

namespace App\Modules\Swagger;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.1.1',
    title: 'BrooklynAI API',
    description: 'API-only Laravel 12 automation platform. Modular Monolith + DDD. '
        .'Read the fixed rules below before building. Where the developer handoff guide and this Swagger disagree, the guide wins until the regenerated spec is deployed.'."\n\n"
        .'WARNING — servers: the Production server listed below is live. Selecting Production in this UI and using Try it out sends real requests to production, including for deprecated NOT LIVE operations. Use Local Development for experiments.'."\n\n"
        .'## Auth and access gate'."\n"
        .'Authenticate with a Sanctum bearer token from POST /api/login. Registration is INTERIM: has_bot_access is server-gated and is the only truth for app access — if it is false, do not enter the app and do not keep the token; re-check on every app start with a saved token via GET /api/user. See POST /api/register for the interim access_expiry rule.'."\n\n"
        .'## Envelope and errors'."\n"
        .'Envelope: most responses are {message, data}. Exceptions with NO message field: validate and variables ({data: ...}), connections start ({redirect_url}) and reconnect ({connection_id, redirect_url, capability}), Picker attach/redeem/resources ({status: ok, ...}). Some successes are message-only (logout, deactivate, password forgot/reset, deletes). Direct Google endpoints return raw Google-shaped payloads, no envelope.'."\n"
        .'Errors are one of {message}, {message, error: machine_code}, {message, errors: {field: [messages]}} (422 validation), or Picker {error: code} / {status: failed, error}. Never show a raw machine code to the user.'."\n\n"
        .'## Platform and language headers'."\n"
        .'Platform header: the production website sends NO X-Client-Platform header; only the /app test console sends X-Client-Platform: spa and the mobile app sends X-Client-Platform: mobile. Never send web or mobile from the website.'."\n"
        .'Responses are localized with the Accept-Language header (en, ar); render catalog labels/descriptions exactly as received for the language you sent, never hardcode them.'."\n\n"
        .'## Catalog hide rule'."\n"
        .'Show an integration/trigger/action only when executable is true, and ALWAYS hard-hide google.analytics even though it currently projects executable: true (no handlers exist). Calendar and Docs project implemented/executable false. Drive and Forms have no direct HTTP endpoints here: they are discovered at runtime from GET /api/catalog and built as workflow triggers/actions.'."\n\n"
        .'## Workflow lifecycle'."\n"
        .'Validate before activate: POST /api/workflows/{id}/activate does NOT check required fields or template syntax — call POST /api/workflows/{id}/validate first and block activation while data.valid is false.'."\n"
        .'Workflow test runs: POST /api/workflows/{id}/test-run/preview then POST /api/workflows/{id}/test-run.'."\n\n"
        .'## Picker'."\n"
        .'Picker redeem CONSUMES the ticket: in workflow flows call POST /api/picker/attach directly; redeem-then-attach fails 410.'."\n\n"
        .'## Execute'."\n"
        .'A failed run still returns 201 — judge data.status and data.error_message, never the HTTP code alone.'."\n\n"
        .'## NOT LIVE services'."\n"
        .'Calendar, Docs and Analytics operations are deprecated DO NOT BUILD reference only. Current Google consent grants only openid/email/profile, drive.file and gmail.send; they will fail until a backend delta announces new scopes/handlers.'."\n\n"
        .'## Exclusions'."\n"
        .'NEVER CALL from any client: the internal scheduler tick (POST /api/internal/scheduler/tick, server-to-server only) and the Meta-facing Facebook leads webhook (GET/POST) — both are deliberately undocumented.'."\n"
        .'Facebook account routes under /api/auth/facebook and /api/facebook are deliberately EXCLUDED from this spec (auth bugs; do not build Facebook login/linking against them) — this is a settled exclusion, not a pending decision.'."\n\n"
        .'## Changelog'."\n"
        .'1.1.1 (2026-12-13): documentation polish only, no API behaviour change — realistic examples across Connections/Picker/Sheets/Executions and the NOT LIVE reference tags (no more generated placeholders); per-endpoint 422 examples naming real request fields; remaining one-word response descriptions replaced with outcome-specific text. '
        .'1.1.0 (2026-12-13): documentation polish only, no API behaviour change — fixed rules restructured into headed sections; realistic examples for auth/execute/validate/errors; register 429 documented; generic OK response descriptions replaced; path parameter names normalized in this spec to {id} (disconnect connection, Sheets append-under-header); named User schema added; production-server warning added. '
        .'1.0.0: initial spec.',
)]
#[OA\Server(url: 'http://localhost:8000', description: 'Local Development')]
#[OA\Server(url: 'https://sea-turtle-app-vshwt.ondigitalocean.app', description: 'Production — LIVE: Try it out sends real requests')]
#[OA\Tag(name: 'Authentication', description: 'User registration and Sanctum-authenticated identity. This API version has no profile-update, change-password, or email-verification endpoints — do not build those screens against it.')]
#[OA\Tag(name: 'Connections', description: 'User-owned Google OAuth connections')]
#[OA\Tag(name: 'Workflows', description: 'Workflow lifecycle: CRUD, restore, activate, pause')]
#[OA\Tag(name: 'Workflow Triggers', description: 'Single trigger per workflow')]
#[OA\Tag(name: 'Workflow Steps', description: 'Positional action steps')]
#[OA\Tag(name: 'Executions', description: 'Manual execution and execution history')]
#[OA\Tag(name: 'Gmail', description: 'Gmail send only (gmail.send scope)')]
#[OA\Tag(name: 'Picker', description: 'Google Picker selection flow: session start, hosted page, ticket attach (redeem consumes — attach directly in workflow flows), mobile return')]
#[OA\Tag(name: 'Drive', description: 'Catalog-only: no direct HTTP endpoints. Drive triggers/actions are discovered from GET /api/catalog and used inside workflows (drive.file scope, Picker-selected files only).')]
#[OA\Tag(name: 'Forms', description: 'Catalog-only: no direct HTTP endpoints. Forms triggers/actions are discovered from GET /api/catalog and used inside workflows (drive.file scope, Picker-selected forms only).')]
#[OA\Tag(name: 'Sheets', description: 'Direct Google Sheets endpoints (legacy surface; workflow Sheets actions come from the catalog)')]
#[OA\Tag(name: 'Calendar (NOT LIVE)', description: 'DO NOT BUILD / NOT LIVE — deprecated reference only; current consent grants no Calendar scope')]
#[OA\Tag(name: 'Docs (NOT LIVE)', description: 'DO NOT BUILD / NOT LIVE — deprecated reference only; current consent grants no Docs scope')]
#[OA\Tag(name: 'Analytics (NOT LIVE)', description: 'DO NOT BUILD / NOT LIVE — deprecated reference only; no Analytics handlers and no Analytics scope in current consent')]
#[OA\Tag(name: 'Catalog', description: 'Integration catalog: triggers, actions, capabilities and config metadata')]
class OpenApi {}
