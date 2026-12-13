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
        description: 'Creates a Picker session (300-second lifetime) and returns the URL to open. Platform: production website sends NO X-Client-Platform header (web hosted page; open picker_url in a popup); the /app test console sends X-Client-Platform: spa (hosted page returning to the console origin); mobile sends X-Client-Platform: mobile (onepick OAuth flow ending at /api/picker/mobile/callback, then a brooklynai://picker/result deeplink). Never send mobile from the website. The user must hold a Google connection with the drive.file scope — without one this returns 409 with the connection start URL to send them to first. Picking a file grants this app access to that file; completion (web /api/picker/complete, or the mobile callback) issues a one-time ticket valid 300 seconds. WEB RESULT CONTRACT: the hosted page postMessages the opener at exactly one trusted origin (the configured frontend origin for web, the APP_URL origin for spa) with {type: brooklynai.picker.result, status: ok, ticket, file, ts} on success — sent TWICE (immediately and again after 300ms), so handle duplicates idempotently and attach only once — or {type: brooklynai.picker.result, status: failed, error, ts} once on failure/cancel. Verify event.origin before trusting a message. If the popup is closed with no message, treat it as cancelled and offer Select again (start a fresh session; the old one expires in 300s). Rate limit: 10 starts/minute per user (429).',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XClientPlatform'),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: false, content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'resource_type', type: 'string', enum: ['drive_file', 'spreadsheet', 'form', 'folder'], default: 'drive_file', example: 'spreadsheet', description: 'Restricts what the Picker accepts; enforced server-side again when the selection is completed.'),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Picker session created', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'picker_url', type: 'string', example: 'https://example.com/picker/hosted?state=a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4', description: 'URL to open in the browser (web) or external browser (mobile).'),
                    new OA\Property(property: 'resource_type', type: 'string', enum: ['drive_file', 'spreadsheet', 'form', 'folder'], example: 'spreadsheet'),
                    new OA\Property(property: 'expires_at', type: 'string', format: 'date-time', example: '2026-12-13T10:35:00.000000Z', description: 'Session expiry: 300 seconds after creation.'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 429, description: 'Rate limited — wait for the Retry-After header (seconds); never auto-retry', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Too many attempts. Please try again later.')],
            )),
            new OA\Response(response: 409, description: 'No Google connection with the drive.file scope', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'error', type: 'string', enum: ['drive_connection_required'], example: 'drive_connection_required'),
                    new OA\Property(property: 'start_url', type: 'string', example: '/api/connections/google/start?capability=drive'),
                ],
            )),
            new OA\Response(response: 422, description: 'Unknown resource_type', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', enum: ['picker_invalid_resource_type'], example: 'picker_invalid_resource_type')],
            )),
            new OA\Response(response: 500, description: 'Session could not be created', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', enum: ['picker_start_failed'], example: 'picker_start_failed')],
            )),
        ],
    )]
    public function start(): void {}

    #[OA\Post(
        path: '/api/picker/redeem',
        operationId: 'picker.redeem',
        tags: ['Picker'],
        summary: 'Redeem a Picker ticket for its file (consumes the ticket)',
        description: 'Resolves a one-time Picker ticket to the file it refers to AND consumes it — redeeming is single-use, exactly like attach. To persist the file ID into a workflow node, call /api/picker/attach directly with the ticket; do NOT redeem first, because a redeemed ticket can no longer be attached (410). Use redeem only when you need the file metadata and will not attach. Tickets are single-use and valid for 300 seconds. Rate limit: 20/minute per user (429).',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['ticket'],
            properties: [
                new OA\Property(property: 'ticket', type: 'string', minLength: 32, maxLength: 128, example: 'a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2', description: 'The one-time ticket exactly as received (64 hex chars as issued). Same ticket attach accepts.'),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Ticket resolved', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'status', type: 'string', enum: ['ok'], example: 'ok'),
                    new OA\Property(property: 'resource_type', type: 'string', enum: ['drive_file', 'spreadsheet', 'form', 'folder'], example: 'spreadsheet'),
                    new OA\Property(property: 'file', ref: '#/components/schemas/PickerFile'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Ticket not found or not owned by the current user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', enum: ['picker_ticket_not_found', 'picker_ticket_not_owned'], example: 'picker_ticket_not_found')],
            )),
            new OA\Response(response: 410, description: 'Ticket already consumed or expired — start a new Picker session', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', enum: ['picker_ticket_consumed', 'picker_ticket_expired'], example: 'picker_ticket_consumed')],
            )),
            new OA\Response(response: 429, description: 'Rate limited — wait for the Retry-After header (seconds); never auto-retry', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Too many attempts. Please try again later.')],
            )),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(
                        property: 'errors',
                        type: 'object',
                        additionalProperties: new OA\AdditionalProperties(
                            type: 'array',
                            items: new OA\Items(type: 'string'),
                        ),
                        example: ['ticket' => ['The ticket field is required.']],
                    ),
                ],
                type: 'object',
            )),
        ],
    )]
    public function redeem(): void {}

    #[OA\Post(
        path: '/api/picker/attach',
        operationId: 'picker.attach',
        tags: ['Picker'],
        summary: 'Attach a picked resource to a workflow trigger or step',
        description: 'Redeems a Picker ticket exactly once and persists the stable Google resource ID into the node\'s config under the returned config_key. Call attach DIRECTLY with the ticket — never redeem first (redeem consumes; attach after redeem returns 410). The ticket itself is temporary (300 seconds, single-use) and is never stored on the workflow. node_type comes from the screen (trigger vs action); node_id is the trigger row ID for node_type trigger (save a new trigger once first to get its id, then attach, then save again), and the step POSITION (1-based) for node_type action. config_key derivation: Drive trigger -> folder_id (folder); Sheets trigger -> spreadsheet_id; Forms trigger -> form_id; Drive action -> file_id (drive_file) except create_folder -> folder_id; Sheets action -> spreadsheet_id; Forms action -> form_id. UNSUPPORTED (422 unsupported_resource): Drive create_file/upload_file/list_accessible_files/search_accessible_files; Sheets create_spreadsheet/copy_sheet_to_spreadsheet/create_spreadsheet_from_template; every Gmail/Calendar/Docs/Analytics node. KNOWN BUG: Drive create_folder attach writes folder_id but the handler reads parent_folder_id (catalog field has no picker object) — do NOT offer Picker for create_folder. CONSUME SEMANTICS: every 422 rejection (unsupported_resource, wrong_resource_type, file_not_accessible) and 403/404 happen BEFORE consumption, so the ticket stays usable — fix the cause and attach again with the same ticket within its 300 seconds; only a successful attach (or redeem) consumes it. Rate limit: 10/minute per user (429).',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['ticket', 'workflow_id', 'node_type', 'node_id'],
            properties: [
                new OA\Property(property: 'ticket', type: 'string', minLength: 32, maxLength: 128, example: 'a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2', description: 'The one-time ticket exactly as received (64 hex chars as issued; same bounds as redeem).'),
                new OA\Property(property: 'workflow_id', type: 'integer', minimum: 1, example: 12),
                new OA\Property(property: 'node_type', type: 'string', enum: ['trigger', 'action'], example: 'trigger'),
                new OA\Property(property: 'node_id', type: 'integer', minimum: 1, example: 5, description: 'Trigger row ID (node_type=trigger) or step position, 1-based (node_type=action). Minimum 1 in both cases.'),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Resource attached and persisted', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'status', type: 'string', enum: ['ok'], example: 'ok'),
                    new OA\Property(property: 'workflow_id', type: 'integer', example: 12),
                    new OA\Property(property: 'node_type', type: 'string', enum: ['trigger', 'action'], example: 'trigger'),
                    new OA\Property(property: 'node_id', type: 'integer', example: 5),
                    new OA\Property(property: 'resource', properties: [                        new OA\Property(property: 'id', type: 'string', example: '1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789'),
                        new OA\Property(property: 'name', type: 'string', nullable: true, example: 'Responses'),                        new OA\Property(property: 'mime_type', type: 'string', nullable: true, example: 'application/vnd.google-apps.spreadsheet'),                        new OA\Property(property: 'web_view_link', type: 'string', nullable: true, example: 'https://docs.google.com/spreadsheets/d/1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789/edit'),
                        new OA\Property(property: 'resource_type', type: 'string', enum: ['drive_file', 'spreadsheet', 'form', 'folder'], example: 'spreadsheet'),
                    ], type: 'object'),
                    new OA\Property(property: 'config_key', type: 'string', enum: ['folder_id', 'spreadsheet_id', 'form_id', 'file_id'], example: 'spreadsheet_id', description: 'Config key the resource ID was stored under, derived from the node (see operation description).'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, description: 'Workflow belongs to another user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', enum: ['workflow_not_owned'], example: 'workflow_not_owned')],
            )),
            new OA\Response(response: 404, description: 'Workflow, node, or ticket not found', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', enum: ['workflow_not_found', 'node_not_found', 'picker_ticket_not_found', 'picker_ticket_not_owned'], example: 'workflow_not_found')],
            )),
            new OA\Response(response: 410, description: 'Ticket already consumed or expired — start a new Picker session', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', enum: ['picker_ticket_consumed', 'picker_ticket_expired'], example: 'picker_ticket_consumed')],
            )),
            new OA\Response(response: 422, description: 'Attach rejected or validation failed', content: new OA\JsonContent(
                oneOf: [
                    new OA\Schema(
                        properties: [
                            new OA\Property(property: 'error', type: 'string', enum: ['unsupported_resource', 'wrong_resource_type', 'file_not_accessible'], example: 'unsupported_resource'),
                        ],
                        type: 'object',
                    ),
                    new OA\Schema(
                        properties: [
                            new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                            new OA\Property(
                                property: 'errors',
                                type: 'object',
                                additionalProperties: new OA\AdditionalProperties(
                                    type: 'array',
                                    items: new OA\Items(type: 'string'),
                                ),
                                example: ['ticket' => ['The ticket field is required.']],
                            ),
                        ],
                        type: 'object',
                    ),
                ],
            )),
            new OA\Response(response: 429, description: 'Rate limited — wait for the Retry-After header (seconds); never auto-retry', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Too many attempts. Please try again later.')],
            )),
        ],
    )]
    public function attach(): void {}

    #[OA\Post(
        path: '/api/picker/complete',
        operationId: 'picker.complete',
        tags: ['Picker'],
        summary: 'Complete a web Picker selection (hosted page callback)',
        description: 'Called by the hosted Picker page\'s JavaScript after the user picks a file — not by API clients directly. The session state nonce in the body is the sole auth, and the request Origin must match the app origin. Sessions live 300 seconds; the issued ticket is single-use for 300 seconds. The picked file is verified through the user\'s Drive connection and checked against the session\'s resource type before a ticket is issued. The hosted page then postMessages the opener (see POST /api/picker/start for the exact message contract; success is sent twice). Note the response convention: most failures return HTTP 200 with {status: failed, error} so the hosted page can render them; only a missing/consumed/expired session returns 410.',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['state'],
            properties: [
                new OA\Property(property: 'state', type: 'string', minLength: 32, maxLength: 128, example: 'a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4', description: 'Session nonce from the picker_url.'),
                new OA\Property(property: 'file_id', type: 'string', maxLength: 191, example: '1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789', description: 'Picked Google file ID. Required unless `error` is sent.'),
                new OA\Property(property: 'error', type: 'string', enum: ['picker_cancelled', 'consent_denied', 'picker_error'], example: 'picker_cancelled', description: 'Picker-side failure. Required unless `file_id` is sent.'),
            ],
            examples: [
                new OA\Examples(example: 'selectionSucceeded', summary: 'User picked a file — send file_id, no error', value: ['state' => 'a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4', 'file_id' => '1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789']),
                new OA\Examples(example: 'selectionCancelled', summary: 'User cancelled — send error, no file_id', value: ['state' => 'a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4', 'error' => 'picker_cancelled']),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Selection completed or failed (check `status`)', content: new OA\JsonContent(
                examples: [
                    new OA\Examples(example: 'ticketIssued', summary: 'Selection completed — one-time ticket issued', value: ['status' => 'ok', 'ticket' => 'a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2', 'resource_type' => 'spreadsheet', 'file' => ['id' => '1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789', 'name' => 'Responses', 'mime_type' => 'application/vnd.google-apps.spreadsheet'], 'expires_at' => '2026-12-13T09:10:00.000000Z']),
                    new OA\Examples(example: 'selectionFailed', summary: 'Selection failed or cancelled — no ticket', value: ['status' => 'failed', 'error' => 'picker_cancelled']),
                ],
                oneOf: [
                    new OA\Schema(
                        properties: [
                            new OA\Property(property: 'status', type: 'string', enum: ['ok'], example: 'ok'),
                            new OA\Property(property: 'ticket', type: 'string', example: 'a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2', description: 'One-time ticket (300 seconds). Attach it directly via /api/picker/attach in workflow flows; redeem only outside workflow flows — redeem consumes it.'),
                            new OA\Property(property: 'resource_type', type: 'string', enum: ['drive_file', 'spreadsheet', 'form', 'folder'], example: 'spreadsheet'),
                            new OA\Property(property: 'file', ref: '#/components/schemas/PickerFile'),
                            new OA\Property(property: 'expires_at', type: 'string', format: 'date-time', example: '2026-12-13T10:35:00.000000Z', description: 'Ticket expiry: 300 seconds after issue.'),
                        ],
                        type: 'object',
                    ),
                    new OA\Schema(
                        properties: [
                            new OA\Property(property: 'status', type: 'string', enum: ['failed'], example: 'failed'),
                            new OA\Property(property: 'error', type: 'string', example: 'picker_cancelled', description: 'e.g. `file_not_accessible`, `wrong_resource_type`, or the Picker-side error sent in the request.'),
                        ],
                        type: 'object',
                    ),
                ],
            )),
            new OA\Response(response: 410, description: 'Session missing, consumed, expired, or not a web session', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'status', type: 'string', enum: ['failed'], example: 'failed'),
                    new OA\Property(property: 'error', type: 'string', example: 'picker_session_expired'),
                ],
            )),
            new OA\Response(response: 422, description: 'Ticket could not be issued, or validation failed', content: new OA\JsonContent(
                oneOf: [
                    new OA\Schema(
                        properties: [
                            new OA\Property(property: 'status', type: 'string', enum: ['failed'], example: 'failed'),
                            new OA\Property(property: 'error', type: 'string', example: 'picker_invalid_file_metadata'),
                        ],
                        type: 'object',
                    ),
                    new OA\Schema(
                        properties: [
                            new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                            new OA\Property(
                                property: 'errors',
                                type: 'object',
                                additionalProperties: new OA\AdditionalProperties(
                                    type: 'array',
                                    items: new OA\Items(type: 'string'),
                                ),
                                example: ['state' => ['The state field is required.']],
                            ),
                        ],
                        type: 'object',
                    ),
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
        description: 'Browser page opened from the picker_url returned by POST /api/picker/start (web and spa platforms). The state nonce is the sole auth; it must be present, unconsumed, unexpired (300-second session), and a web/spa-platform session. This endpoint never consumes the session — the page JavaScript completes the selection via POST /api/picker/complete and postMessages the result to the single trusted opener origin (success sent twice; see picker start). Served with Cache-Control: no-store and Referrer-Policy: no-referrer because the URL carries a short-lived credential. Clients never call this directly; they open picker_url in a popup.',
        parameters: [
            new OA\Parameter(name: 'state', in: 'query', required: true, schema: new OA\Schema(type: 'string', example: 'a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4')),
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
        description: 'Google redirects here after the mobile onepick flow — never call directly. The state nonce must belong to a mobile-platform session (300-second lifetime); it is consumed exactly once. On success the picked file is verified, a one-time ticket (300 seconds) is created, and the browser is redirected (302) to /picker/mobile/return with a single-use return token (60 seconds). A missing session returns the HTML error page (410); a cancelled pick still redirects to the return page carrying the failure.',
        parameters: [
            new OA\Parameter(name: 'state', in: 'query', required: true, schema: new OA\Schema(type: 'string', example: 'a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4')),
            new OA\Parameter(name: 'code', in: 'query', required: false, description: 'OAuth authorization code from Google; absent when the user cancelled.', schema: new OA\Schema(type: 'string', example: '4/0AX4XfWh8aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789abcdefghij')),
            new OA\Parameter(name: 'picked_file_ids', in: 'query', required: false, description: 'Comma-separated picked file IDs from the onepick flow.', schema: new OA\Schema(type: 'string', example: '1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789')),
        ],
        responses: [
            new OA\Response(response: 302, description: 'Redirect to the mobile return page', headers: [
                new OA\Header(header: 'Location', description: '`/picker/mobile/return?rt=<return-token>`', schema: new OA\Schema(type: 'string', example: '/picker/mobile/return?rt=a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2')),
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
        description: 'Renders a page that hands the result back to the app via the brooklynai://picker/result deep link: ?status=success&ticket=<ticket> on success (the app then calls /api/picker/attach directly with its Sanctum token — redeem only outside workflow flows, it consumes the ticket), or ?status=failed&error=<code> on failure. The return token is single-use with a 60-second lifetime — reloading this page returns 410, which is expected. The ticket itself is valid 300 seconds from issue.',
        parameters: [
            new OA\Parameter(name: 'rt', in: 'query', required: true, description: 'Single-use return token from the mobile callback redirect.', schema: new OA\Schema(type: 'string', example: 'a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Deep-link redirect page (HTML)', content: new OA\MediaType(mediaType: 'text/html')),
            new OA\Response(response: 410, description: 'Return token missing, consumed, or expired (HTML error page)', content: new OA\MediaType(mediaType: 'text/html')),
        ],
    )]
    public function mobileReturn(): void {}
}
