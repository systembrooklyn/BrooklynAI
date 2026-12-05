<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'PickerFile',
    description: 'The Google file a Picker ticket refers to, as verified through the user\'s Drive connection.',
    required: ['file_id', 'resource_type'],
    properties: [
        new OA\Property(property: 'file_id', type: 'string'),
        new OA\Property(property: 'name', type: 'string', nullable: true),
        new OA\Property(property: 'mime_type', type: 'string', nullable: true),
        new OA\Property(property: 'resource_type', type: 'string', enum: ['drive_file', 'spreadsheet', 'form', 'folder']),
        new OA\Property(property: 'web_view_link', type: 'string', nullable: true),
    ],
    type: 'object',
)]
class PickerFileSchema {}
