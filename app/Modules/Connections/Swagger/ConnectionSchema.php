<?php

namespace App\Modules\Connections\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Connection',
    required: ['id', 'provider', 'external_account_id', 'scopes', 'status', 'created_at', 'updated_at'],
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'provider', type: 'string', example: 'google'),
        new OA\Property(property: 'external_account_id', type: 'string'),
        new OA\Property(property: 'email', type: 'string', format: 'email', nullable: true),
        new OA\Property(property: 'display_name', type: 'string', nullable: true),
        new OA\Property(property: 'scopes', type: 'array', items: new OA\Items(type: 'string')),
        new OA\Property(property: 'status', type: 'string', enum: ['active', 'error', 'needs_reauth', 'revoked']),
        new OA\Property(property: 'capabilities', type: 'array', items: new OA\Items(type: 'string'), description: 'Capabilities the granted scopes authorise, derived from scopes (drive.file authorises drive, sheets and forms).'),
        new OA\Property(property: 'has_refresh_token', type: 'boolean', description: 'False when Google never returned a refresh token; the connection can never refresh and is incomplete.'),
        new OA\Property(property: 'token_expires_at', type: 'string', format: 'date-time', nullable: true, description: 'Access-token expiry, when known. An expired access token with a refresh token is normal: it is refreshed transparently on use.'),
        new OA\Property(property: 'needs_reauth', type: 'boolean', description: 'True when status is not active or no refresh token exists. Send the user to reconnect.'),
        new OA\Property(property: 'incomplete', type: 'boolean', description: 'True when no refresh token exists. Same condition as needs_reauth for a stored-active connection.'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ],
    type: 'object',
)]
class ConnectionSchema {}
