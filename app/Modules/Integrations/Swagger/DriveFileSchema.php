<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'DriveFile',
    required: ['id', 'name', 'mime_type'],
    properties: [
        new OA\Property(property: 'id', type: 'string'),
        new OA\Property(property: 'name', type: 'string', nullable: true),
        new OA\Property(property: 'mime_type', type: 'string', nullable: true),
        new OA\Property(property: 'size', type: 'string', nullable: true, description: 'Byte size as string (Drive API v3 convention)'),
        new OA\Property(property: 'web_view_link', type: 'string', nullable: true, format: 'uri'),
        new OA\Property(property: 'parents', type: 'array', items: new OA\Items(type: 'string')),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'properties', type: 'object', additionalProperties: true, nullable: true),
        new OA\Property(property: 'created_time', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'modified_time', type: 'string', format: 'date-time', nullable: true),
    ],
    type: 'object',
)]
class DriveFileSchema {}
