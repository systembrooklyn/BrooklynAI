<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CatalogAction',
    required: ['action_key', 'label', 'description', 'implemented', 'executable', 'config'],
    properties: [
        new OA\Property(property: 'action_key', type: 'string', example: 'send_email'),
        new OA\Property(property: 'label', type: 'string', example: 'Send Email'),
        new OA\Property(property: 'description', type: 'string', example: 'Send a new email message.'),
        new OA\Property(property: 'capability', type: 'string', nullable: true, enum: ['gmail', 'drive', 'sheets', 'forms'], description: 'Connection capability this action needs (gmail = gmail.send; drive/sheets/forms all share drive.file). Null means no Google capability is required.', example: 'gmail'),
        new OA\Property(property: 'implemented', type: 'boolean', description: 'Backend fact: an execution handler exists for this action.', example: true),
        new OA\Property(property: 'executable', type: 'boolean', description: 'Client hide rule: offer this action only when true (and never offer google.analytics nodes — hard-hide exception).', example: true),
        new OA\Property(
            property: 'config',
            type: 'object',
            additionalProperties: new OA\AdditionalProperties(ref: '#/components/schemas/CatalogField'),
            description: 'Config field definitions as a MAP keyed by field key (not a list; there is no item_kind — array values use a fixed slot list). An empty config serializes as {} not [].',
            example: ['to' => ['label' => 'To', 'type' => 'email', 'required' => true], 'subject' => ['label' => 'Subject', 'type' => 'string', 'required' => true], 'is_html' => ['label' => 'HTML body', 'type' => 'boolean', 'required' => false, 'default' => true]],
        ),
    ],
    type: 'object',
)]
class CatalogActionSchema {}
