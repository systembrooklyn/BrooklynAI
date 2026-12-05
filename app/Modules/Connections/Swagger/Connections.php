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
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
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
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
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
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
            new OA\Parameter(ref: '#/components/parameters/XClientPlatform'),
        ],
        requestBody: new OA\RequestBody(required: false, content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'capability', type: 'string', nullable: true, example: 'gmail'),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'redirect_url', type: 'string', format: 'uri')],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
        ],
    )]
    public function start(): void {}

    #[OA\Post(
        path: '/api/connections/{id}/reconnect',
        operationId: 'connections.reconnect',
        tags: ['Connections'],
        summary: 'Reconnect an existing connection (fresh OAuth flow)',
        description: 'Starts a fresh Google OAuth flow for the same connection. The callback upserts by (user, provider, external account), so the existing connection row is updated in place and workflows keep referencing it by id. `capability` is optional: when omitted it is derived from the connection\'s granted scopes (first capability they authorise; a drive.file connection reconnects as `drive`).',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
            new OA\Parameter(ref: '#/components/parameters/XClientPlatform'),
        ],
        requestBody: new OA\RequestBody(required: false, content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'capability', type: 'string', nullable: true, example: 'drive'),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'connection_id', type: 'integer'),
                    new OA\Property(property: 'redirect_url', type: 'string', format: 'uri'),
                    new OA\Property(property: 'capability', type: 'string'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, description: 'No reconnectable capability (error: no_reconnectable_capability) or unknown capability.'),
        ],
    )]
    public function reconnect(): void {}

    #[OA\Delete(
        path: '/api/connections/{connection}',
        operationId: 'connections.disconnect',
        tags: ['Connections'],
        summary: 'Disconnect a user-owned connection',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'connection', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string')],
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
        parameters: [
            new OA\Parameter(name: 'code', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'state', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(response: 302, description: 'Redirect to configured frontend with status or error query param'),
            new OA\Response(response: 500, description: 'Server misconfigured'),
        ],
    )]
    public function callback(): void {}
}
