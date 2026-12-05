<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CatalogTrigger',
    required: ['trigger_key', 'label', 'description', 'strategy', 'config'],
    properties: [
        new OA\Property(property: 'trigger_key', type: 'string'),
        new OA\Property(property: 'label', type: 'string'),
        new OA\Property(property: 'description', type: 'string'),
        new OA\Property(property: 'strategy', type: 'string', enum: ['poll', 'webhook', 'provider_push', 'schedule']),
        new OA\Property(property: 'capability', type: 'string', nullable: true),
        new OA\Property(
            property: 'config',
            type: 'object',
            additionalProperties: new OA\AdditionalProperties(ref: '#/components/schemas/CatalogField'),
        ),
    ],
    type: 'object',
)]
class CatalogTriggerSchema {}
