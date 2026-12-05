<?php

namespace App\Modules\Automation\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'WorkflowTrigger',
    required: ['id', 'integration_key', 'trigger_key', 'strategy', 'config'],
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'integration_key', type: 'string', example: 'google.gmail'),
        new OA\Property(property: 'trigger_key', type: 'string', example: 'new_email_received'),
        new OA\Property(property: 'connection_id', type: 'integer', nullable: true),
        new OA\Property(property: 'strategy', type: 'string', enum: ['poll', 'webhook', 'provider_push', 'schedule']),
        new OA\Property(property: 'config', type: 'object', additionalProperties: true),
        new OA\Property(property: 'interval_minutes', type: 'integer', nullable: true),
    ],
    type: 'object',
)]
class WorkflowTriggerSchema {}
