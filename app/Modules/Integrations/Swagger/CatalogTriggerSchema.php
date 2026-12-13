<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CatalogTrigger',
    required: ['trigger_key', 'label', 'description', 'strategy', 'implemented', 'executable', 'config'],
    properties: [
        new OA\Property(property: 'trigger_key', type: 'string', example: 'new_form_response'),
        new OA\Property(property: 'label', type: 'string', example: 'New Form Response'),
        new OA\Property(property: 'description', type: 'string', example: 'Trigger when a new response is submitted to the form.'),
        new OA\Property(property: 'strategy', type: 'string', enum: ['poll', 'webhook', 'provider_push', 'schedule'], example: 'poll'),
        new OA\Property(property: 'capability', type: 'string', nullable: true, enum: ['gmail', 'drive', 'sheets', 'forms'], description: 'Connection capability this trigger needs (gmail = gmail.send; drive/sheets/forms all share drive.file). Null means no Google capability is required (e.g. schedule).', example: 'forms'),
        new OA\Property(property: 'implemented', type: 'boolean', description: 'Backend fact: a poll strategy/handler exists for this trigger.', example: true),
        new OA\Property(property: 'executable', type: 'boolean', description: 'Client hide rule: offer this trigger only when true (and never offer google.analytics nodes — hard-hide exception).', example: true),
        new OA\Property(
            property: 'config',
            type: 'object',
            additionalProperties: new OA\AdditionalProperties(ref: '#/components/schemas/CatalogField'),
            description: 'Config field definitions as a MAP keyed by field key (not a list; there is no item_kind — array values use a fixed slot list). An empty config serializes as {} not [].',
            example: ['form_id' => ['label' => 'Form ID', 'type' => 'string', 'required' => true, 'picker' => ['resource_type' => 'form', 'mime_type' => 'application/vnd.google-apps.form']]],
        ),
    ],
    type: 'object',
)]
class CatalogTriggerSchema {}
