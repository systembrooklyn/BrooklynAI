<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'DrivePermission',
    required: ['permission_id', 'type', 'role'],
    properties: [
        new OA\Property(property: 'permission_id', type: 'string'),
        new OA\Property(property: 'type', type: 'string', enum: ['user', 'group', 'domain']),
        new OA\Property(property: 'role', type: 'string', enum: ['reader', 'commenter', 'writer']),
        new OA\Property(property: 'email_address', type: 'string', nullable: true),
        new OA\Property(property: 'domain', type: 'string', nullable: true),
    ],
    type: 'object',
)]
class DrivePermissionSchema {}
