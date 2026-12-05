<?php

namespace App\Modules\Swagger;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'BrooklynAI API',
    description: 'API-only Laravel 12 automation platform. Modular Monolith + DDD. '
        .'Authenticate with a Sanctum bearer token from POST /api/login. '
        .'Responses are localized with the Accept-Language header (en, ar). '
        .'Workflow test runs: POST /api/workflows/{id}/test-run/preview then POST /api/workflows/{id}/test-run. '
        .'Deliberately undocumented here: the internal scheduler tick (POST /api/internal/scheduler/tick, server-to-server), '
        .'the Meta-facing Facebook leads webhook, and the Facebook account routes under /api/auth/facebook and /api/facebook '
        .'(pending a product decision to annotate or formally exclude them).',
)]
#[OA\Server(url: 'http://localhost:8000', description: 'Local Development')]
#[OA\Server(url: 'https://sea-turtle-app-vshwt.ondigitalocean.app', description: 'Production')]
#[OA\Tag(name: 'Authentication', description: 'User registration and Sanctum-authenticated identity')]
#[OA\Tag(name: 'Connections', description: 'User-owned Google OAuth connections')]
#[OA\Tag(name: 'Workflows', description: 'Workflow lifecycle: CRUD, restore, activate, pause')]
#[OA\Tag(name: 'Workflow Triggers', description: 'Single trigger per workflow')]
#[OA\Tag(name: 'Workflow Steps', description: 'Positional action steps')]
#[OA\Tag(name: 'Executions', description: 'Manual execution and execution history')]
#[OA\Tag(name: 'Gmail', description: 'Gmail send only (gmail.send scope)')]
#[OA\Tag(name: 'Picker', description: 'Google Picker selection flow: session start, hosted page, ticket redeem/attach, mobile return')]
#[OA\Tag(name: 'Calendar', description: 'Google Calendar events')]
#[OA\Tag(name: 'Sheets', description: 'Google Sheets')]
#[OA\Tag(name: 'Docs', description: 'Google Docs')]
#[OA\Tag(name: 'Analytics', description: 'Google Analytics (GA4)')]
#[OA\Tag(name: 'Catalog', description: 'Integration catalog: triggers, actions, capabilities and config metadata')]
class OpenApi {}
