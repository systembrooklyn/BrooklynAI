<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CatalogAuth',
    required: ['type'],
    properties: [
        new OA\Property(property: 'type', type: 'string', example: 'oauth2'),
    ],
    type: 'object',
)]
class CatalogAuthSchema {}
