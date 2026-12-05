<?php

namespace App\Modules\Swagger;

use OpenApi\Attributes as OA;

#[OA\Response(
    response: 'Unauthorized',
    description: 'Unauthenticated.',
    content: new OA\JsonContent(
        properties: [
            new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.'),
        ],
        type: 'object',
    ),
)]
class UnauthorizedComponent {}
