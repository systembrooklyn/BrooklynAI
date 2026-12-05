<?php

namespace App\Modules\Execution\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Execution',
    required: ['id', 'workflow_id', 'status', 'trigger_source', 'created_at', 'updated_at'],
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'workflow_id', type: 'integer'),
        new OA\Property(property: 'status', type: 'string', enum: ['pending', 'running', 'completed', 'failed']),
        new OA\Property(property: 'trigger_source', type: 'string', enum: ['manual', 'poll', 'schedule', 'test'], description: '`test` marks a Dynamic Run Test execution; test executions never affect production polling.'),
        new OA\Property(property: 'trigger_payload', type: 'object', nullable: true, additionalProperties: true),
        new OA\Property(property: 'idempotency_key', type: 'string', nullable: true),
        new OA\Property(property: 'error_message', type: 'string', nullable: true),
        new OA\Property(property: 'started_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'finished_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
        new OA\Property(
            property: 'steps',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/ExecutionStep'),
        ),
    ],
    type: 'object',
)]
class ExecutionSchema {}
