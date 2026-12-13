<?php

namespace App\Modules\Identity\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'User',
    description: 'Authenticated user object returned by POST /api/login (data.user) and GET /api/user (data). Gate app entry on has_bot_access: if false, do not enter the app and do not keep the token; re-check on every app start with a saved token via GET /api/user. Note: POST /api/register returns a different inline shape (it carries st_num and no avatar), so it does not reference this schema.',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 42),
        new OA\Property(property: 'name', type: 'string', example: 'Amr Sallam'),
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'amr@example.com'),
        new OA\Property(property: 'avatar', type: 'string', nullable: true, example: null),
        new OA\Property(property: 'has_bot_access', type: 'boolean', example: true, description: 'Server-gated access flag. If false, do not enter the app and do not keep the token; re-check on every app start with a saved token via GET /api/user.'),
        new OA\Property(property: 'access_expiry', type: 'string', format: 'date', nullable: true, example: '2027-12-31', description: 'Server-side access expiry date. Clients must not send or rely on this to grant access. The example date shows the format only.'),
    ],
    type: 'object',
)]
class UserSchema {}
