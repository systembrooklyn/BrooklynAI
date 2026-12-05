<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CatalogField',
    required: ['label', 'type', 'required'],
    properties: [
        new OA\Property(property: 'label', type: 'string'),
        new OA\Property(property: 'type', type: 'string', enum: ['string', 'text', 'email', 'boolean', 'integer', 'select']),
        new OA\Property(property: 'required', type: 'boolean'),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'default', nullable: true),
        new OA\Property(
            property: 'options',
            type: 'array',
            nullable: true,
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(property: 'value', type: 'string'),
                    new OA\Property(property: 'label', type: 'string'),
                ],
            ),
        ),
        new OA\Property(
            property: 'options_source',
            type: 'object',
            nullable: true,
            properties: [
                new OA\Property(property: 'operation_id', type: 'string'),
                new OA\Property(
                    property: 'params',
                    type: 'object',
                    additionalProperties: new OA\AdditionalProperties(type: 'string'),
                ),
            ],
        ),
        new OA\Property(
            property: 'picker',
            type: 'object',
            nullable: true,
            description: 'Present when this field must be filled with Google Picker instead of free text. Start a Picker session for the resource_type, then POST the ticket to /api/picker/attach — the stable Google resource ID is persisted under this field\'s config key.',
            properties: [
                new OA\Property(property: 'resource_type', type: 'string', enum: ['drive_file', 'spreadsheet', 'form', 'folder']),
                new OA\Property(property: 'mime_type', type: 'string', nullable: true, description: 'Google MIME type the Picker is restricted to; null for drive_file (any file).'),
            ],
        ),
    ],
    type: 'object',
)]
class CatalogFieldSchema {}
