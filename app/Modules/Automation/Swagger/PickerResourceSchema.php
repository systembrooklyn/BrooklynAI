<?php

namespace App\Modules\Automation\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'PickerResource',
    description: 'A Google resource persisted in a node config, enriched from Drive for display. `error: resource_unavailable` means the stored ID could not be resolved (deleted, access lost, or no connection); the ID is still listed.',
    required: ['id', 'resource_type'],
    properties: [
        new OA\Property(property: 'id', type: 'string', example: '1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789', description: 'Stable Google resource ID stored in the node config.'),
        new OA\Property(property: 'name', type: 'string', nullable: true, example: 'Responses'),
        new OA\Property(property: 'mime_type', type: 'string', nullable: true, example: 'application/vnd.google-apps.spreadsheet'),
        new OA\Property(property: 'web_view_link', type: 'string', nullable: true, example: 'https://docs.google.com/spreadsheets/d/1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789/edit'),
        new OA\Property(property: 'resource_type', type: 'string', enum: ['drive_file', 'spreadsheet', 'form', 'folder'], example: 'spreadsheet'),
        new OA\Property(property: 'error', type: 'string', nullable: true, enum: ['resource_unavailable'], example: null),
    ],
    type: 'object',
)]
class PickerResourceSchema {}
