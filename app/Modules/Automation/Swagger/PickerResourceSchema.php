<?php

namespace App\Modules\Automation\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'PickerResource',
    description: 'A Google resource persisted in a node config, enriched from Drive for display. `error: resource_unavailable` means the stored ID could not be resolved (deleted, access lost, or no connection); the ID is still listed.',
    required: ['id', 'resource_type'],
    properties: [
        new OA\Property(property: 'id', type: 'string', description: 'Stable Google resource ID stored in the node config.'),
        new OA\Property(property: 'name', type: 'string', nullable: true),
        new OA\Property(property: 'mime_type', type: 'string', nullable: true),
        new OA\Property(property: 'web_view_link', type: 'string', nullable: true),
        new OA\Property(property: 'resource_type', type: 'string', enum: ['drive_file', 'spreadsheet', 'form', 'folder']),
        new OA\Property(property: 'error', type: 'string', nullable: true, enum: ['resource_unavailable']),
    ],
    type: 'object',
)]
class PickerResourceSchema {}
