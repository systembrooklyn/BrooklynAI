<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CatalogIntegration',
    required: ['integration_key', 'provider_key', 'name', 'description', 'category', 'auth', 'triggers', 'actions'],
    properties: [
        new OA\Property(property: 'integration_key', type: 'string', example: 'google.gmail'),
        new OA\Property(property: 'provider_key', type: 'string', example: 'google'),
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'description', type: 'string'),
        new OA\Property(property: 'category', type: 'string'),
        new OA\Property(property: 'auth', ref: '#/components/schemas/CatalogAuth'),
        new OA\Property(property: 'triggers', type: 'array', items: new OA\Items(ref: '#/components/schemas/CatalogTrigger')),
        new OA\Property(property: 'actions', type: 'array', items: new OA\Items(ref: '#/components/schemas/CatalogAction')),
    ],
    type: 'object',
)]
class CatalogIntegrationSchema {}
