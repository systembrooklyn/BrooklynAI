<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CatalogAction',
    required: ['action_key', 'label', 'description', 'config'],
    properties: [
        new OA\Property(property: 'action_key', type: 'string'),
        new OA\Property(property: 'label', type: 'string'),
        new OA\Property(property: 'description', type: 'string'),
        new OA\Property(property: 'capability', type: 'string', nullable: true),
        new OA\Property(
            property: 'config',
            type: 'object',
            additionalProperties: new OA\AdditionalProperties(ref: '#/components/schemas/CatalogField'),
        ),
    ],
    type: 'object',
)]
class CatalogActionSchema {}
