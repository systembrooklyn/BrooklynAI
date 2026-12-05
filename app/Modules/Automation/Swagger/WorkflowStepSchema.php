<?php

namespace App\Modules\Automation\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'WorkflowStep',
    required: ['id', 'position', 'integration_key', 'action_key', 'config'],
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'position', type: 'integer', minimum: 1),
        new OA\Property(property: 'integration_key', type: 'string', example: 'google.gmail'),
        new OA\Property(property: 'action_key', type: 'string', example: 'send_email'),
        new OA\Property(property: 'connection_id', type: 'integer', nullable: true),
        new OA\Property(property: 'config', type: 'object', additionalProperties: true),
    ],
    type: 'object',
)]
class WorkflowStepSchema {}
