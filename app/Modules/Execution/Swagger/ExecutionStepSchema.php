<?php

namespace App\Modules\Execution\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ExecutionStep',
    required: ['id', 'position', 'step_snapshot', 'status', 'created_at', 'updated_at'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 61),
        new OA\Property(property: 'position', type: 'integer', example: 1),
        new OA\Property(property: 'step_snapshot', type: 'object', additionalProperties: true, example: ['integration_key' => 'google.gmail', 'action_key' => 'send_email', 'connection_id' => 3, 'config' => ['to' => '{{ trigger.output.email }}', 'subject' => 'Your registration is confirmed', 'body' => 'Hello {{ trigger.output.name }}, thanks for registering.', 'is_html' => false]]),
        new OA\Property(property: 'status', type: 'string', enum: ['pending', 'running', 'completed', 'failed', 'skipped'], example: 'completed'),
        new OA\Property(property: 'input', type: 'object', nullable: true, additionalProperties: true, example: ['to' => 'amr@example.com', 'subject' => 'Your registration is confirmed', 'body' => 'Hello Amr Sallam, thanks for registering.', 'is_html' => false]),
        new OA\Property(property: 'output', type: 'object', nullable: true, additionalProperties: true, example: ['message' => 'Email sent successfully!']),
        new OA\Property(property: 'error_message', type: 'string', nullable: true, example: null),
        new OA\Property(property: 'started_at', type: 'string', format: 'date-time', nullable: true, example: '2026-12-13T09:05:00.000000Z'),
        new OA\Property(property: 'finished_at', type: 'string', format: 'date-time', nullable: true, example: '2026-12-13T09:05:04.000000Z'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-12-13T09:05:00.000000Z'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-12-13T09:05:04.000000Z'),
    ],
    type: 'object',
)]
class ExecutionStepSchema {}
