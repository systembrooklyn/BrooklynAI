<?php

namespace App\Modules\Automation\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'WorkflowVariable',
    description: 'One template variable the editor can offer. `availability: guaranteed` means present and non-null in every payload; `optional` means present but possibly null (null resolves to an empty string in templates).',
    required: ['path', 'label', 'type', 'source', 'description', 'availability'],
    properties: [
        new OA\Property(property: 'path', type: 'string', example: 'trigger.output.email'),
        new OA\Property(property: 'label', type: 'string'),
        new OA\Property(property: 'type', type: 'string', example: 'string'),
        new OA\Property(property: 'source', type: 'object', additionalProperties: true, description: 'Where the variable comes from: `{type: trigger, integration_key, trigger_key}` or `{type: step, position, integration_key, action_key}`.'),
        new OA\Property(property: 'description', type: 'string'),
        new OA\Property(property: 'availability', type: 'string', enum: ['guaranteed', 'optional']),
    ],
    type: 'object',
)]
class WorkflowVariableSchema {}
