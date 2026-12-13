<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'DriveFile',
    description: 'Drive file shape returned inside workflow step outputs (catalog action get_file_details etc.). Reference schema: no direct HTTP operation returns it.',
    required: ['id', 'name', 'mime_type'],
    properties: [
        new OA\Property(property: 'id', type: 'string', example: '1aBcDeFgHiJkLmNoPqRsTuVwXyZ012345'),
        new OA\Property(property: 'name', type: 'string', nullable: true, example: 'Q4 Report.pdf'),
        new OA\Property(property: 'mime_type', type: 'string', nullable: true, example: 'application/pdf'),
        new OA\Property(property: 'size', type: 'string', nullable: true, description: 'Byte size as string (Drive API v3 convention)', example: '245760'),
        new OA\Property(property: 'web_view_link', type: 'string', nullable: true, format: 'uri', example: 'https://drive.google.com/file/d/1aBcDeFgHiJkLmNoPqRsTuVwXyZ012345/view'),
        new OA\Property(property: 'parents', type: 'array', items: new OA\Items(type: 'string'), example: ['0aBcDeFgHiJkLmNoPqRsTuVwXyZ0123']),
        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Quarterly operations report.'),
        new OA\Property(property: 'properties', type: 'object', additionalProperties: true, nullable: true, example: ['department' => 'operations']),
        new OA\Property(property: 'created_time', type: 'string', format: 'date-time', nullable: true, example: '2026-12-01T09:00:00Z'),
        new OA\Property(property: 'modified_time', type: 'string', format: 'date-time', nullable: true, example: '2026-12-10T14:30:00Z'),
    ],
    type: 'object',
)]
class DriveFileSchema {}
