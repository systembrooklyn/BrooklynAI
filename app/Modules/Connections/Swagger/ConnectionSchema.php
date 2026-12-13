<?php

namespace App\Modules\Connections\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Connection',
    required: ['id', 'provider', 'external_account_id', 'scopes', 'status', 'created_at', 'updated_at'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 7),
        new OA\Property(property: 'provider', type: 'string', example: 'google'),
        new OA\Property(property: 'external_account_id', type: 'string', example: '109876543210987654321'),
        new OA\Property(property: 'email', type: 'string', format: 'email', nullable: true, example: 'amr@example.com'),
        new OA\Property(property: 'display_name', type: 'string', nullable: true, example: 'Amr Sallam'),
        new OA\Property(property: 'scopes', type: 'array', items: new OA\Items(type: 'string'), example: ['openid', 'https://www.googleapis.com/auth/userinfo.email', 'https://www.googleapis.com/auth/userinfo.profile', 'https://www.googleapis.com/auth/gmail.send', 'https://www.googleapis.com/auth/drive.file']),
        new OA\Property(property: 'status', type: 'string', enum: ['active', 'error', 'needs_reauth', 'revoked'], example: 'active'),
        new OA\Property(property: 'capabilities', type: 'array', items: new OA\Items(type: 'string', enum: ['gmail', 'drive', 'sheets', 'forms']), example: ['gmail', 'drive', 'sheets', 'forms'], description: 'Capabilities the granted scopes authorise, derived from scopes in map order gmail, drive, sheets, forms (gmail.send authorises gmail; drive.file authorises drive, sheets and forms together — they cannot be split). An identity-only connection (openid/email/profile only) lists [].'),
        new OA\Property(property: 'has_refresh_token', type: 'boolean', example: true, description: 'False when Google never returned a refresh token; the connection can never refresh and is incomplete.'),
        new OA\Property(property: 'token_expires_at', type: 'string', format: 'date-time', nullable: true, example: '2026-12-13T11:30:00.000000Z', description: 'Access-token expiry, when known. An expired access token with a refresh token is normal: it is refreshed transparently on use.'),
        new OA\Property(property: 'needs_reauth', type: 'boolean', example: false, description: 'True when status is not active or no refresh token exists. Send the user to reconnect.'),
        new OA\Property(property: 'incomplete', type: 'boolean', example: false, description: 'True when no refresh token exists. Same condition as needs_reauth for a stored-active connection.'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-12-01T09:15:00.000000Z'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-12-13T10:30:00.000000Z'),
    ],
    type: 'object',
)]
class ConnectionSchema {}
