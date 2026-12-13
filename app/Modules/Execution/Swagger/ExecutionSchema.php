<?php

namespace App\Modules\Execution\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Execution',
    description: 'Judge a run by status/error_message, not by HTTP code: a failed manual/test run still returns 201. In the executions LIST, steps is always [] — fetch GET /api/executions/{id} for step detail.',
    required: ['id', 'workflow_id', 'status', 'trigger_source', 'created_at', 'updated_at'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 30),
        new OA\Property(property: 'workflow_id', type: 'integer', example: 12),
        new OA\Property(property: 'status', type: 'string', enum: ['pending', 'running', 'completed', 'failed'], example: 'completed'),
        new OA\Property(property: 'trigger_source', type: 'string', enum: ['manual', 'poll', 'schedule', 'test'], example: 'manual', description: '`test` marks a Dynamic Run Test execution; test executions never affect production polling.'),
        new OA\Property(property: 'trigger_payload', type: 'object', nullable: true, additionalProperties: true, example: ['email' => 'amr@example.com', 'name' => 'Amr Sallam', 'phone' => '01001234567']),
        new OA\Property(property: 'idempotency_key', type: 'string', nullable: true, example: '3f8a2c1e-7b4d-4e9a-a1c2-5d6e7f8a9b0c'),
        new OA\Property(property: 'error_message', type: 'string', nullable: true, example: null),
        new OA\Property(property: 'started_at', type: 'string', format: 'date-time', nullable: true, example: '2026-12-13T09:05:00.000000Z'),
        new OA\Property(property: 'finished_at', type: 'string', format: 'date-time', nullable: true, example: '2026-12-13T09:05:04.000000Z'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-12-13T09:05:00.000000Z'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-12-13T09:05:04.000000Z'),
        new OA\Property(
            property: 'steps',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/ExecutionStep'),
            description: 'Populated on single-execution fetch and run responses; always [] in the list response.',
        ),
    ],
    type: 'object',
)]
class ExecutionSchema {}
