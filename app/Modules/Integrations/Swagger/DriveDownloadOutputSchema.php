<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'DriveDownloadOutput',
    required: ['file_id', 'storage_path', 'size'],
    properties: [
        new OA\Property(property: 'file_id', type: 'string'),
        new OA\Property(property: 'storage_path', type: 'string', description: 'BrooklynAI internal storage path; pass to a subsequent Upload File step as storage_path config'),
        new OA\Property(property: 'size', type: 'integer'),
    ],
    type: 'object',
)]
class DriveDownloadOutputSchema {}
