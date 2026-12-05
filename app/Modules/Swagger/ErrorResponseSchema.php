<?php

namespace App\Modules\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ErrorResponse',
    description: 'Generic error response.',
    required: ['message'],
    properties: [
        new OA\Property(property: 'message', type: 'string'),
    ],
    type: 'object',
)]
class ErrorResponseSchema {}
