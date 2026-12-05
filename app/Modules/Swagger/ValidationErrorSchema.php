<?php

namespace App\Modules\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ValidationError',
    description: 'Laravel FormRequest validation failure (HTTP 422).',
    required: ['message', 'errors'],
    properties: [
        new OA\Property(property: 'message', type: 'string'),
        new OA\Property(
            property: 'errors',
            type: 'object',
            additionalProperties: new OA\AdditionalProperties(
                type: 'array',
                items: new OA\Items(type: 'string'),
            ),
        ),
    ],
    type: 'object',
)]
class ValidationErrorSchema {}
