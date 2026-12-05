<?php

namespace App\Modules\Execution\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ExecutionStep',
    required: ['id', 'position', 'step_snapshot', 'status', 'created_at', 'updated_at'],
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'position', type: 'integer'),
        new OA\Property(property: 'step_snapshot', type: 'object', additionalProperties: true),
        new OA\Property(property: 'status', type: 'string', enum: ['pending', 'running', 'completed', 'failed', 'skipped']),
        new OA\Property(property: 'input', type: 'object', nullable: true, additionalProperties: true),
        new OA\Property(property: 'output', type: 'object', nullable: true, additionalProperties: true),
        new OA\Property(property: 'error_message', type: 'string', nullable: true),
        new OA\Property(property: 'started_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'finished_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ],
    type: 'object',
)]
class ExecutionStepSchema {}
