<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CatalogField',
    description: 'One config field definition. Optional keys (description, default, options, options_source, picker) are present ONLY when set — absent means not applicable, never null-check for existence beyond presence. Render label/description exactly as received for the Accept-Language sent.',
    required: ['label', 'type', 'required'],
    properties: [
        new OA\Property(property: 'label', type: 'string', example: 'Label'),
        new OA\Property(property: 'type', type: 'string', enum: ['string', 'text', 'email', 'boolean', 'integer', 'select'], example: 'select'),
        new OA\Property(property: 'required', type: 'boolean', example: true),
        new OA\Property(property: 'description', type: 'string', description: 'Present only when the field has a description.', example: 'Gmail label ID to add.'),
        new OA\Property(property: 'default', description: 'Present only when set. Untyped: its JSON type follows the field type (string/integer/boolean). The server does NOT apply defaults — the client pre-fills new-node forms from it and sends the value explicitly.', example: true),
        new OA\Property(
            property: 'options',
            type: 'array',
            description: 'Present only for select fields with fixed options.',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(property: 'value', type: 'string', example: 'reader'),
                    new OA\Property(property: 'label', type: 'string', example: 'Reader'),
                ],
            ),
            example: [['value' => 'reader', 'label' => 'Reader'], ['value' => 'commenter', 'label' => 'Commenter'], ['value' => 'writer', 'label' => 'Writer']],
        ),
        new OA\Property(
            property: 'options_source',
            type: 'object',
            description: 'Present only when options are loaded from another operation.',
            properties: [
                new OA\Property(property: 'operation_id', type: 'string', example: 'gmail.labels'),
                new OA\Property(
                    property: 'params',
                    type: 'object',
                    additionalProperties: new OA\AdditionalProperties(type: 'string'),
                    example: ['connection_id' => '{{connection_id}}'],
                ),
            ],
            example: ['operation_id' => 'gmail.labels', 'params' => ['connection_id' => '{{connection_id}}']],
        ),
        new OA\Property(
            property: 'picker',
            type: 'object',
            description: 'Present only when this field must be filled with Google Picker instead of free text. Send resource_type as-is to POST /api/picker/start (default drive_file when a field has no picker object), then POST the ticket to /api/picker/attach — the stable Google resource ID is persisted under this field\'s config key. Never offer Picker for a field without a picker object (notably Drive create_folder parent_folder_id: known backend bug, attach would write folder_id which the handler ignores).',
            properties: [
                new OA\Property(property: 'resource_type', type: 'string', enum: ['drive_file', 'spreadsheet', 'form', 'folder'], example: 'form'),
                new OA\Property(property: 'mime_type', type: 'string', nullable: true, description: 'Google MIME type the Picker is restricted to; null for drive_file (any file).', example: 'application/vnd.google-apps.form'),
            ],
            example: ['resource_type' => 'form', 'mime_type' => 'application/vnd.google-apps.form'],
        ),
    ],
    type: 'object',
)]
class CatalogFieldSchema {}
