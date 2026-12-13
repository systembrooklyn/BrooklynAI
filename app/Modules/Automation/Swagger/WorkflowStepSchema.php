<?php

namespace App\Modules\Automation\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'WorkflowStep',
    required: ['id', 'position', 'integration_key', 'action_key', 'config'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 21),
        new OA\Property(property: 'position', type: 'integer', minimum: 1, example: 1),
        new OA\Property(property: 'integration_key', type: 'string', example: 'google.gmail'),
        new OA\Property(property: 'action_key', type: 'string', example: 'send_email'),
        new OA\Property(property: 'connection_id', type: 'integer', nullable: true, example: 3),
        new OA\Property(property: 'config', description: 'Per-action config map. NOTE: an empty step config serializes as [] (JSON array), not {} — accept both when reading.', example: ['to' => '{{ trigger.output.email }}', 'subject' => 'Your registration is confirmed', 'body' => 'Hello {{ trigger.output.name }}, thanks for registering.', 'is_html' => false]),
    ],
    type: 'object',
)]
class WorkflowStepSchema {}
