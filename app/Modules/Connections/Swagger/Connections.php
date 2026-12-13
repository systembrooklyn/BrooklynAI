<?php

namespace App\Modules\Connections\Swagger;

use OpenApi\Attributes as OA;

class Connections
{
    #[OA\Get(
        path: '/api/connections',
        operationId: 'connections.list',
        tags: ['Connections'],
        summary: 'List user-owned connections',
        description: 'One row per Google account. capabilities is derived from granted scopes (gmail.send -> gmail; drive.file -> drive+sheets+forms). An identity-only row (capabilities []) authorises nothing — do not select it for any capability. A needs_reauth row must be reconnected before use.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Connections listed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Connections retrieved successfully'),
                    new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Connection')),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
        ],
    )]
    public function index(): void {}

    #[OA\Get(
        path: '/api/connections/{id}',
        operationId: 'connections.show',
        tags: ['Connections'],
        summary: 'Show one user-owned connection, with derived status',
        description: 'Same Connection object as the list, including capabilities (derived from scopes), has_refresh_token, token_expires_at, needs_reauth and incomplete. Status is stored, but needs_reauth is derived: it is true when the stored status is not active or no refresh token exists. Revocation is only detected when a refresh is attempted (invalid_grant), at which point the stored status is set to needs_reauth.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 7)),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Connection returned.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Connections retrieved successfully'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/Connection'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function show(): void {}

    #[OA\Post(
        path: '/api/connections/google/start',
        operationId: 'connections.startGoogle',
        tags: ['Connections'],
        summary: 'Begin Google OAuth for a capability',
        description: 'Consent model: gmail is separable (gmail.send only); drive, sheets and forms all share the single drive.file scope and cannot be split — connecting any one of them authorises all three. Current consent grants only openid/email/profile plus gmail.send and/or drive.file. TRAP: omitting capability starts an identity-only flow (openid/email/profile, no API scope) whose connection authorises nothing — always send an explicit capability. An unknown capability returns 422 validation (errors.capability: Unknown capability.). Platform: production website sends NO X-Client-Platform header and navigates the current tab to redirect_url; /app sends spa; mobile sends mobile. Landing after consent: web/spa land on the configured landing with ?status=connected or ?error=<oauth_code>; mobile deeplinks with status=success or status=failed&error=<oauth_code>. OAuth error codes: oauth_state_invalid, oauth_state_expired, oauth_state_replayed, oauth_code_exchange_failed, oauth_scope_invalid, oauth_account_fetch_failed, oauth_connection_failed. Response has NO message/data envelope: {redirect_url} only.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
            new OA\Parameter(ref: '#/components/parameters/XClientPlatform'),
        ],
        requestBody: new OA\RequestBody(required: false, content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'capability', type: 'string', nullable: true, enum: ['gmail', 'drive', 'sheets', 'forms'], example: 'gmail', description: 'Required in practice: omitting it creates an identity-only connection that authorises nothing.'),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Google OAuth redirect URL returned.', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'redirect_url', type: 'string', format: 'uri', example: 'https://accounts.google.com/o/oauth2/v2/auth?client_id=123456789012-abcdefghijklmnopqrstuvwxyz123456.apps.googleusercontent.com&redirect_uri=https%3A%2F%2Fexample.com%2Fapi%2Fconnections%2Fgoogle%2Fcallback&response_type=code&scope=openid%20email%20profile%20https%3A%2F%2Fwww.googleapis.com%2Fauth%2Fgmail.send&access_type=offline&prompt=consent&state=a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4')],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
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
                        example: ['capability' => ['Unknown capability.']],
                    ),
                ],
                type: 'object',
            )),
        ],
    )]
    public function start(): void {}

    #[OA\Post(
        path: '/api/connections/{id}/reconnect',
        operationId: 'connections.reconnect',
        tags: ['Connections'],
        summary: 'Reconnect an existing connection (fresh OAuth flow)',
        description: 'Starts a fresh Google OAuth flow for the same connection. The callback upserts by (user, provider, external account), so the existing connection row is updated in place and workflows keep referencing it by id. `capability` is optional: when omitted it is derived from the connection\'s granted scopes in map order gmail -> drive -> sheets -> forms (a drive.file connection reconnects as `drive`, re-requesting drive.file; a merged gmail+drive.file row reconnects as `gmail` — send capability explicitly when the workflow needs drive/sheets/forms so the right capability is re-consented). Unknown capability returns 422 validation; a connection whose scopes authorise no capability returns 422 {error: no_reconnectable_capability, message}. Response has NO envelope: {connection_id, redirect_url, capability}. Consent model: gmail is separable (gmail.send only); drive, sheets and forms all share the single drive.file scope and cannot be split — connecting any one of them authorises all three. Current consent grants only openid/email/profile plus gmail.send and/or drive.file. TRAP: omitting capability starts an identity-only flow (openid/email/profile, no API scope) whose connection authorises nothing — always send an explicit capability. An unknown capability returns 422 validation (errors.capability: Unknown capability.). Platform: production website sends NO X-Client-Platform header and navigates the current tab to redirect_url; /app sends spa; mobile sends mobile. Landing after consent: web/spa land on the configured landing with ?status=connected or ?error=<oauth_code>; mobile deeplinks with status=success or status=failed&error=<oauth_code>. OAuth error codes: oauth_state_invalid, oauth_state_expired, oauth_state_replayed, oauth_code_exchange_failed, oauth_scope_invalid, oauth_account_fetch_failed, oauth_connection_failed.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 7)),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
            new OA\Parameter(ref: '#/components/parameters/XClientPlatform'),
        ],
        requestBody: new OA\RequestBody(required: false, content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'capability', type: 'string', nullable: true, enum: ['gmail', 'drive', 'sheets', 'forms'], example: 'drive', description: 'Send explicitly to control which capability is re-consented; omitted = derived in gmail/drive/sheets/forms order.'),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Reconnect redirect URL returned.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'connection_id', type: 'integer', example: 7),
                    new OA\Property(property: 'redirect_url', type: 'string', format: 'uri', example: 'https://accounts.google.com/o/oauth2/v2/auth?client_id=123456789012-abcdefghijklmnopqrstuvwxyz123456.apps.googleusercontent.com&redirect_uri=https%3A%2F%2Fexample.com%2Fapi%2Fconnections%2Fgoogle%2Fcallback&response_type=code&scope=openid%20email%20profile%20https%3A%2F%2Fwww.googleapis.com%2Fauth%2Fdrive.file&access_type=offline&prompt=consent&state=a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4'),
                    new OA\Property(property: 'capability', type: 'string', enum: ['gmail', 'drive', 'sheets', 'forms'], example: 'drive', description: 'The capability actually being reconnected (explicit or derived).'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, description: 'No reconnectable capability, or unknown capability (validation shape)', content: new OA\JsonContent(
                oneOf: [
                    new OA\Schema(
                        properties: [
                            new OA\Property(property: 'error', type: 'string', enum: ['no_reconnectable_capability'], example: 'no_reconnectable_capability'),
                            new OA\Property(property: 'message', type: 'string', example: 'This connection has no reconnectable capability: its granted scopes do not authorise any known capability.'),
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
                                example: ['capability' => ['Unknown capability.']],
                            ),
                        ],
                        type: 'object',
                    ),
                ],
            )),
        ],
    )]
    public function reconnect(): void {}

    #[OA\Delete(
        path: '/api/connections/{id}',
        operationId: 'connections.disconnect',
        tags: ['Connections'],
        summary: 'Disconnect a user-owned connection',
        description: 'HARD DELETE: the connection row and its stored tokens are permanently deleted (not soft-deleted, not restorable). Workflow triggers/steps referencing it keep existing with connection_id set to null and will fail validation/execution until a new connection is chosen. This does NOT revoke access at Google — the grant remains in the user\'s Google account until they remove it there. Confirm with the user before calling.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'The connection id (same id used on show/reconnect).', schema: new OA\Schema(type: 'integer', example: 7)),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Connection disconnected and deleted.', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Connection disconnected successfully')],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function destroy(): void {}

    #[OA\Get(
        path: '/api/connections/google/callback',
        operationId: 'connections.googleCallback',
        tags: ['Connections'],
        summary: 'Google OAuth callback (redirects to frontend)',
        description: 'Reached only by Google after a connections start/reconnect — never call directly. The platform stored with the OAuth state decides the landing: web (no header at start) and spa land on the configured web/spa landing with ?status=connected on success or ?error=<oauth_code> on failure (strip the query, then re-list connections); mobile deeplinks to the app with status=success or status=failed&error=<oauth_code> (note: success/failed are the MOBILE forms only — web never receives status=success). OAuth error codes: oauth_state_invalid, oauth_state_expired, oauth_state_replayed, oauth_code_exchange_failed, oauth_scope_invalid, oauth_account_fetch_failed, oauth_connection_failed.',
        parameters: [
            new OA\Parameter(name: 'code', in: 'query', required: false, schema: new OA\Schema(type: 'string', example: '4/0AX4XfWh8aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789abcdefghij')),
            new OA\Parameter(name: 'state', in: 'query', required: false, schema: new OA\Schema(type: 'string', example: 'a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4')),
        ],
        responses: [
            new OA\Response(response: 302, description: 'Web/spa: ?status=connected or ?error=<oauth_code>. Mobile deeplink: status=success or status=failed&error=<oauth_code>.', headers: [
                new OA\Header(header: 'Location', description: 'Configured landing (web/spa) or app deeplink (mobile) with the status/error query described above.', schema: new OA\Schema(type: 'string', example: 'https://example.com/connections?status=connected')),
            ]),
            new OA\Response(response: 500, description: 'Server misconfigured (landing URL not configured)', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', enum: ['server_misconfigured'], example: 'server_misconfigured')],
            )),
        ],
    )]
    public function callback(): void {}
}
