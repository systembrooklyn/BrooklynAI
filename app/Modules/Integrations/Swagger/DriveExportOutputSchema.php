<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'DriveExportOutput',
    description: 'Workflow export_workspace_file step output shape. Reference schema: no direct HTTP operation returns it.',
    required: ['file_id', 'storage_path', 'mime_type', 'size'],
    properties: [
        new OA\Property(property: 'file_id', type: 'string', example: '1aBcDeFgHiJkLmNoPqRsTuVwXyZ012345'),
        new OA\Property(property: 'storage_path', type: 'string', example: 'downloads/1aBcDeFgHiJkLmNoPqRsTuVwXyZ012345/report.pdf'),
        new OA\Property(property: 'mime_type', type: 'string', example: 'application/pdf'),
        new OA\Property(property: 'size', type: 'integer', description: 'Must not exceed 10 MB (Google Drive export limit)', example: 245760),
    ],
    type: 'object',
)]
class DriveExportOutputSchema {}
