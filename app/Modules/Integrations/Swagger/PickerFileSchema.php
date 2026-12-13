<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'PickerFile',
    description: 'The Google file a Picker ticket refers to, as verified through the user\'s Drive connection.',
    required: ['file_id', 'resource_type'],
    properties: [
        new OA\Property(property: 'file_id', type: 'string', example: '1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789'),
        new OA\Property(property: 'name', type: 'string', nullable: true, example: 'Responses'),
        new OA\Property(property: 'mime_type', type: 'string', nullable: true, example: 'application/vnd.google-apps.spreadsheet'),
        new OA\Property(property: 'resource_type', type: 'string', enum: ['drive_file', 'spreadsheet', 'form', 'folder'], example: 'spreadsheet'),
        new OA\Property(property: 'web_view_link', type: 'string', nullable: true, example: 'https://docs.google.com/spreadsheets/d/1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789/edit'),
    ],
    type: 'object',
)]
class PickerFileSchema {}
