<?php

namespace App\Modules\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CapabilityError',
    description: 'Workflow capability or compatibility validation failure (HTTP 409).',
    required: ['message', 'error', 'context'],
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'The selected connection does not grant the required capability.'),
        new OA\Property(
            property: 'error',
            type: 'string',
            enum: [
                'missing_connection',
                'connection_not_found_or_not_owned',
                'unsupported_capability',
                'missing_scopes',
                'unknown_integration',
                'unknown_trigger',
                'unknown_action',
                'incompatible_trigger',
                'not_implemented',
            ],
        ),
        new OA\Property(property: 'context', type: 'object', additionalProperties: true, example: ['capability' => 'gmail']),
    ],
    type: 'object',
)]
class CapabilityErrorSchema {}
