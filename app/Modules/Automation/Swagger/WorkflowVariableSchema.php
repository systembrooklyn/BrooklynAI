<?php

namespace App\Modules\Automation\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'WorkflowVariable',
    description: 'One template variable the editor can offer. `availability: guaranteed` means present and non-null in every payload; `optional` means present but possibly null (null resolves to an empty string in templates). INSERTABILITY (derive it; there is no insertable field): only scalar paths are insertable as {{ path }}. The root paths `trigger` and `steps.N.output`, and any variable whose type is object/array (incl. array<string>), are REFERENCE ONLY — show greyed out, never insert: {{ trigger }} is invalid (a field path is required) and embedding an object/array value inside text passes syntax validation but FAILS at execution (the resolver stringifies only scalars/null).',
    required: ['path', 'label', 'type', 'source', 'description', 'availability'],
    properties: [
        new OA\Property(property: 'path', type: 'string', example: 'trigger.output.email', description: 'Template path without braces. Root paths (trigger, steps.N.output) are non-insertable reference entries.'),
        new OA\Property(property: 'label', type: 'string', example: 'Respondent email'),
        new OA\Property(property: 'type', type: 'string', enum: ['string', 'integer', 'boolean', 'object', 'array', 'array<string>'], description: 'Value type. object/array (incl. array<string>) variables are non-insertable.', example: 'string'),
        new OA\Property(
            property: 'source',
            type: 'object',
            description: 'Where the variable comes from. Trigger variables: {type: trigger, integration_key, trigger_key}. Step variables: {type: step, position, integration_key, action_key}.',
            properties: [
                new OA\Property(property: 'type', type: 'string', enum: ['trigger', 'step'], example: 'trigger'),
                new OA\Property(property: 'position', type: 'integer', description: 'Step variables only: 1-based step position.', example: 1),
                new OA\Property(property: 'integration_key', type: 'string', example: 'google.forms'),
                new OA\Property(property: 'trigger_key', type: 'string', description: 'Trigger variables only.', example: 'new_form_response'),
                new OA\Property(property: 'action_key', type: 'string', description: 'Step variables only.', example: 'send_email'),
            ],
        ),
        new OA\Property(property: 'description', type: 'string', example: 'Email address of the form respondent.'),
        new OA\Property(property: 'availability', type: 'string', enum: ['guaranteed', 'optional'], example: 'guaranteed'),
    ],
    type: 'object',
)]
class WorkflowVariableSchema {}
