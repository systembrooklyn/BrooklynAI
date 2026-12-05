<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CatalogResponse',
    required: ['integrations'],
    properties: [
        new OA\Property(property: 'integrations', type: 'array', items: new OA\Items(ref: '#/components/schemas/CatalogIntegration')),
    ],
    type: 'object',
)]
class CatalogResponseSchema {}
