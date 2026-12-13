<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'DriveDownloadOutput',
    description: 'Workflow download_file step output shape. Reference schema: no direct HTTP operation returns it.',
    required: ['file_id', 'storage_path', 'size'],
    properties: [
        new OA\Property(property: 'file_id', type: 'string', example: '1aBcDeFgHiJkLmNoPqRsTuVwXyZ012345'),
        new OA\Property(property: 'storage_path', type: 'string', description: 'BrooklynAI internal storage path; pass to a subsequent Upload File step as storage_path config', example: 'downloads/1aBcDeFgHiJkLmNoPqRsTuVwXyZ012345/report.pdf'),
        new OA\Property(property: 'size', type: 'integer', example: 245760),
    ],
    type: 'object',
)]
class DriveDownloadOutputSchema {}
