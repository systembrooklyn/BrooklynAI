<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

class Picker
{
    #[OA\Post(
        path: '/api/picker/start',
        operationId: 'picker.start',
        tags: ['Picker'],
        summary: 'Start a Google Picker session',
        description: 'Creates a short-lived Picker session and returns the URL to open. Send `X-Client-Platform: mobile` for the mobile flow (the returned URL begins the onepick OAuth flow that ends at `/api/picker/mobile/callback`); otherwise the web hosted page is used. The user must hold a Google connection with the `drive.file` scope — without one this returns 409 with the connection start URL to send them to first. Picking a file in the Picker grants this app access to that file; the selection itself is completed by `/api/picker/complete` (web) or the mobile callback, which issue a one-time ticket.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XClientPlatform'),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: false, content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'resource_type', type: 'string', enum: ['drive_file', 'spreadsheet', 'form', 'folder'], default: 'drive_file', description: 'Restricts what the Picker accepts; enforced server-side again when the selection is completed.'),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Picker session created', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'picker_url', type: 'string', description: 'URL to open in the browser (web) or external browser (mobile).'),
                    new OA\Property(property: 'resource_type', type: 'string', enum: ['drive_file', 'spreadsheet', 'form', 'folder']),
                    new OA\Property(property: 'expires_at', type: 'string', format: 'date-time'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 409, description: 'No Google connection with the drive.file scope', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'error', type: 'string', enum: ['drive_connection_required']),
                    new OA\Property(property: 'start_url', type: 'string', example: '/api/connections/google/start?capability=drive'),
                ],
            )),
            new OA\Response(response: 422, description: 'Unknown resource_type', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', enum: ['picker_invalid_resource_type'])],
            )),
            new OA\Response(response: 500, description: 'Session could not be created', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', enum: ['picker_start_failed'])],
            )),
        ],
    )]
    public function start(): void {}

    #[OA\Post(
        path: '/api/picker/redeem',
        operationId: 'picker.redeem',
        tags: ['Picker'],
        summary: 'Redeem a Picker ticket for its file (read-only check)',
        description: 'Resolves a one-time Picker ticket to the file it refers to, without consuming it. Use this to display the picked file; use `/api/picker/attach` to persist the file ID into a workflow node (attach redeems the ticket exactly once). Tickets are single-use and short-lived.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['ticket'],
            properties: [
                new OA\Property(property: 'ticket', type: 'string', minLength: 32, maxLength: 128),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Ticket resolved', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'status', type: 'string', enum: ['ok']),
                    new OA\Property(property: 'resource_type', type: 'string', enum: ['drive_file', 'spreadsheet', 'form', 'folder']),
                    new OA\Property(property: 'file', ref: '#/components/schemas/PickerFile'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Ticket not found or not owned by the current user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', enum: ['picker_ticket_not_found', 'picker_ticket_expired'])],
            )),
            new OA\Response(response: 410, description: 'Ticket already consumed or expired — start a new Picker session', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', enum: ['picker_ticket_consumed', 'picker_ticket_expired'])],
            )),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
        ],
    )]
    public function redeem(): void {}

    #[OA\Post(
        path: '/api/picker/attach',
        operationId: 'picker.attach',
        tags: ['Picker'],
        summary: 'Attach a picked resource to a workflow trigger or step',
        description: 'Redeems a Picker ticket exactly once and persists the stable Google resource ID into the node\'s config under the returned `config_key`. The ticket itself is temporary and is never stored on the workflow. `node_id` is the trigger row ID for `node_type: trigger`, and the step POSITION (1-based) for `node_type: action`. On `wrong_resource_type` or `file_not_accessible` the ticket is NOT consumed — the user can pick again.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['ticket', 'workflow_id', 'node_type', 'node_id'],
            properties: [
                new OA\Property(property: 'ticket', type: 'string', minLength: 1),
                new OA\Property(property: 'workflow_id', type: 'integer', minimum: 1),
                new OA\Property(property: 'node_type', type: 'string', enum: ['trigger', 'action']),
                new OA\Property(property: 'node_id', type: 'integer', minimum: 0, description: 'Trigger row ID (node_type=trigger) or step position, 1-based (node_type=action).'),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Resource attached and persisted', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'status', type: 'string', enum: ['ok']),
                    new OA\Property(property: 'workflow_id', type: 'integer'),
                    new OA\Property(property: 'node_type', type: 'string', enum: ['trigger', 'action']),
                    new OA\Property(property: 'node_id', type: 'integer'),
                    new OA\Property(property: 'resource', properties: [
                        new OA\Property(property: 'id', type: 'string'),
                        new OA\Property(property: 'name', type: 'string', nullable: true),
                        new OA\Property(property: 'mime_type', type: 'string', nullable: true),
                        new OA\Property(property: 'web_view_link', type: 'string', nullable: true),
                        new OA\Property(property: 'resource_type', type: 'string', enum: ['drive_file', 'spreadsheet', 'form', 'folder']),
                    ], type: 'object'),
                    new OA\Property(property: 'config_key', type: 'string', description: 'Config key the resource ID was stored under (e.g. `spreadsheet_id`).'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, description: 'Workflow belongs to another user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', enum: ['workflow_not_owned'])],
            )),
            new OA\Response(response: 404, description: 'Workflow, node, or ticket not found', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', enum: ['workflow_not_found', 'node_not_found', 'picker_ticket_not_found', 'picker_ticket_not_owned'])],
            )),
            new OA\Response(response: 410, description: 'Ticket already consumed or expired — start a new Picker session', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', enum: ['picker_ticket_consumed', 'picker_ticket_expired'])],
            )),
            new OA\Response(response: 422, description: 'Attach rejected or validation failed', content: new OA\JsonContent(
                oneOf: [
                    new OA\Schema(
                        properties: [
                            new OA\Property(property: 'error', type: 'string', enum: ['unsupported_resource', 'wrong_resource_type', 'file_not_accessible']),
                        ],
                        type: 'object',
                    ),
                    new OA\Schema(ref: '#/components/schemas/ValidationError'),
                ],
            )),
        ],
    )]
    public function attach(): void {}

    #[OA\Post(
        path: '/api/picker/complete',
        operationId: 'picker.complete',
        tags: ['Picker'],
        summary: 'Complete a web Picker selection (hosted page callback)',
        description: 'Called by the hosted Picker page\'s JavaScript after the user picks a file — not by API clients directly. The session `state` nonce in the body is the sole auth, and the request Origin must match the app origin. The picked file is verified through the user\'s Drive connection and checked against the session\'s resource type before a one-time ticket is issued. Note the response convention: most failures return HTTP 200 with `{status: failed, error}` so the hosted page can render them; only a missing/consumed/expired session returns 410.',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['state'],
            properties: [
                new OA\Property(property: 'state', type: 'string', minLength: 32, maxLength: 128, description: 'Session nonce from the picker_url.'),
                new OA\Property(property: 'file_id', type: 'string', maxLength: 191, description: 'Picked Google file ID. Required unless `error` is sent.'),
                new OA\Property(property: 'error', type: 'string', enum: ['picker_cancelled', 'consent_denied', 'picker_error'], description: 'Picker-side failure. Required unless `file_id` is sent.'),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Selection completed or failed (check `status`)', content: new OA\JsonContent(
                oneOf: [
                    new OA\Schema(
                        properties: [
                            new OA\Property(property: 'status', type: 'string', enum: ['ok']),
                            new OA\Property(property: 'ticket', type: 'string', description: 'One-time ticket for `/api/picker/redeem` or `/api/picker/attach`.'),
                            new OA\Property(property: 'resource_type', type: 'string', enum: ['drive_file', 'spreadsheet', 'form', 'folder']),
                            new OA\Property(property: 'file', ref: '#/components/schemas/PickerFile'),
                            new OA\Property(property: 'expires_at', type: 'string', format: 'date-time'),
                        ],
                        type: 'object',
                    ),
                    new OA\Schema(
                        properties: [
                            new OA\Property(property: 'status', type: 'string', enum: ['failed']),
                            new OA\Property(property: 'error', type: 'string', description: 'e.g. `file_not_accessible`, `wrong_resource_type`, or the Picker-side error sent in the request.'),
                        ],
                        type: 'object',
                    ),
                ],
            )),
            new OA\Response(response: 410, description: 'Session missing, consumed, expired, or not a web session', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'status', type: 'string', enum: ['failed']),
                    new OA\Property(property: 'error', type: 'string'),
                ],
            )),
            new OA\Response(response: 422, description: 'Ticket could not be issued, or validation failed', content: new OA\JsonContent(
                oneOf: [
                    new OA\Schema(
                        properties: [
                            new OA\Property(property: 'status', type: 'string', enum: ['failed']),
                            new OA\Property(property: 'error', type: 'string'),
                        ],
                        type: 'object',
                    ),
                    new OA\Schema(ref: '#/components/schemas/ValidationError'),
                ],
            )),
        ],
    )]
    public function complete(): void {}

    #[OA\Get(
        path: '/picker/hosted',
        operationId: 'picker.hosted',
        tags: ['Picker'],
        summary: 'Hosted Google Picker page (web)',
        description: 'Browser page opened from the `picker_url` returned by `/api/picker/start`. The `state` nonce is the sole auth; it must be present, unconsumed, unexpired, and a web-platform session. This endpoint never consumes the session — the page\'s JavaScript completes the selection via `/api/picker/complete`. Served with `Cache-Control: no-store` and `Referrer-Policy: no-referrer` because the URL carries a short-lived credential.',
        parameters: [
            new OA\Parameter(name: 'state', in: 'query', required: true, schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Hosted Picker page (HTML)', content: new OA\MediaType(mediaType: 'text/html')),
            new OA\Response(response: 410, description: 'Session missing, consumed, expired, or a mobile session (HTML error page)', content: new OA\MediaType(mediaType: 'text/html')),
        ],
    )]
    public function hosted(): void {}

    #[OA\Get(
        path: '/api/picker/mobile/callback',
        operationId: 'picker.mobileCallback',
        tags: ['Picker'],
        summary: 'Mobile Picker OAuth callback (onepick)',
        description: 'Google redirects here after the mobile onepick flow. The `state` nonce must belong to a mobile-platform session; it is consumed exactly once. On success the picked file is verified, a one-time ticket is created, and the browser is redirected (302) to `/picker/mobile/return` with a short-lived return token. A missing session returns the HTML error page (410); a cancelled pick still redirects to the return page carrying the failure.',
        parameters: [
            new OA\Parameter(name: 'state', in: 'query', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'code', in: 'query', required: false, description: 'OAuth authorization code from Google; absent when the user cancelled.', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'picked_file_ids', in: 'query', required: false, description: 'Comma-separated picked file IDs from the onepick flow.', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(response: 302, description: 'Redirect to the mobile return page', headers: [
                new OA\Header(header: 'Location', description: '`/picker/mobile/return?rt=<return-token>`', schema: new OA\Schema(type: 'string')),
            ]),
            new OA\Response(response: 410, description: 'Session missing, consumed, expired, or not a mobile session (HTML error page)', content: new OA\MediaType(mediaType: 'text/html')),
        ],
    )]
    public function mobileCallback(): void {}

    #[OA\Get(
        path: '/picker/mobile/return',
        operationId: 'picker.mobileReturn',
        tags: ['Picker'],
        summary: 'Mobile Picker return page (deep-link handoff)',
        description: 'Renders a page that hands the result back to the app via the `brooklynai://picker/result` deep link: `?status=success&ticket=<ticket>` on success (the app then calls `/api/picker/redeem` or `/api/picker/attach` with its Sanctum token), or `?status=failed&error=<code>` on failure. The return token is single-use — reloading this page returns 410, which is expected.',
        parameters: [
            new OA\Parameter(name: 'rt', in: 'query', required: true, description: 'Single-use return token from the mobile callback redirect.', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Deep-link redirect page (HTML)', content: new OA\MediaType(mediaType: 'text/html')),
            new OA\Response(response: 410, description: 'Session missing, consumed, expired, or not a mobile session (HTML error page)', content: new OA\MediaType(mediaType: 'text/html')),
        ],
    )]
    public function mobileReturn(): void {}
}
