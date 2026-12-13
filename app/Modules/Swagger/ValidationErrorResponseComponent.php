<?php

namespace App\Modules\Swagger;

use OpenApi\Attributes as OA;

#[OA\Response(
    response: 'ValidationErrorResponse',
    description: 'Validation failed.',
    content: new OA\JsonContent(
        properties: [
            new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
            new OA\Property(
                property: 'errors',
                type: 'object',
                additionalProperties: new OA\AdditionalProperties(
                    type: 'array',
                    items: new OA\Items(type: 'string'),
                ),
                example: ['email' => ['The email field is required.']],
            ),
        ],
        type: 'object',
    ),
)]
class ValidationErrorResponseComponent {}
