<?php

namespace App\Modules\Automation\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'WorkflowTrigger',
    required: ['id', 'integration_key', 'trigger_key', 'strategy', 'config'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 5),
        new OA\Property(property: 'integration_key', type: 'string', example: 'google.forms'),
        new OA\Property(property: 'trigger_key', type: 'string', example: 'new_form_response'),
        new OA\Property(property: 'connection_id', type: 'integer', nullable: true, example: 3),
        new OA\Property(property: 'strategy', type: 'string', enum: ['poll', 'webhook', 'provider_push', 'schedule'], example: 'poll'),
        new OA\Property(property: 'config', type: 'object', additionalProperties: true, description: 'Per-trigger config map. An empty trigger config serializes as {} (object), not [].', example: ['form_id' => '1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789']),
        new OA\Property(property: 'interval_minutes', type: 'integer', nullable: true, example: 5),
    ],
    type: 'object',
)]
class WorkflowTriggerSchema {}
