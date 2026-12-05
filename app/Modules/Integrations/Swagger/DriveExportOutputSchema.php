<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'DriveExportOutput',
    required: ['file_id', 'storage_path', 'mime_type', 'size'],
    properties: [
        new OA\Property(property: 'file_id', type: 'string'),
        new OA\Property(property: 'storage_path', type: 'string'),
        new OA\Property(property: 'mime_type', type: 'string'),
        new OA\Property(property: 'size', type: 'integer', description: 'Must not exceed 10 MB (Google Drive export limit)'),
    ],
    type: 'object',
)]
class DriveExportOutputSchema {}
