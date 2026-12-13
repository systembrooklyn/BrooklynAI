<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CatalogIntegration',
    required: ['integration_key', 'provider_key', 'name', 'description', 'category', 'implemented', 'executable', 'auth', 'triggers', 'actions'],
    properties: [
        new OA\Property(property: 'integration_key', type: 'string', example: 'google.gmail'),
        new OA\Property(property: 'provider_key', type: 'string', example: 'google'),
        new OA\Property(property: 'name', type: 'string', example: 'Gmail'),
        new OA\Property(property: 'description', type: 'string', example: 'Send, receive, and manage emails through Google Gmail.'),
        new OA\Property(property: 'category', type: 'string', example: 'email'),
        new OA\Property(property: 'implemented', type: 'boolean', description: 'Backend fact: at least one trigger/action of this integration has an execution handler.', example: true),
        new OA\Property(property: 'executable', type: 'boolean', description: 'Client hide rule: show this integration only when true. EXCEPTION: always hard-hide google.analytics even though it currently projects true (no handlers exist).', example: true),
        new OA\Property(property: 'auth', ref: '#/components/schemas/CatalogAuth'),
        new OA\Property(property: 'triggers', type: 'array', items: new OA\Items(ref: '#/components/schemas/CatalogTrigger')),
        new OA\Property(property: 'actions', type: 'array', items: new OA\Items(ref: '#/components/schemas/CatalogAction')),
    ],
    type: 'object',
)]
class CatalogIntegrationSchema {}
