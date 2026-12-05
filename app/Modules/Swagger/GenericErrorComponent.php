<?php

namespace App\Modules\Swagger;

use OpenApi\Attributes as OA;

#[OA\Response(
    response: 'GenericError',
    description: 'Generic error.',
    content: new OA\JsonContent(
        properties: [
            new OA\Property(property: 'message', type: 'string'),
        ],
        type: 'object',
    ),
)]
class GenericErrorComponent {}
