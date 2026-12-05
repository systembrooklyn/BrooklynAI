<?php

namespace App\Modules\Swagger;

use OpenApi\Attributes as OA;

#[OA\Response(
    response: 'NotFound',
    description: 'Resource not found or not owned by the current user.',
    content: new OA\JsonContent(
        properties: [
            new OA\Property(property: 'message', type: 'string', example: 'Resource not found.'),
        ],
        type: 'object',
    ),
)]
class NotFoundComponent {}
