<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'DrivePermission',
    description: 'Drive permission shape from workflow share_file step output. Reference schema: no direct HTTP operation returns it.',
    required: ['permission_id', 'type', 'role'],
    properties: [
        new OA\Property(property: 'permission_id', type: 'string', example: '1234567890'),
        new OA\Property(property: 'type', type: 'string', enum: ['user', 'group', 'domain'], example: 'user'),
        new OA\Property(property: 'role', type: 'string', enum: ['reader', 'commenter', 'writer'], example: 'reader'),
        new OA\Property(property: 'email_address', type: 'string', nullable: true, example: 'teammate@example.com'),
        new OA\Property(property: 'domain', type: 'string', nullable: true, example: 'example.com'),
    ],
    type: 'object',
)]
class DrivePermissionSchema {}
