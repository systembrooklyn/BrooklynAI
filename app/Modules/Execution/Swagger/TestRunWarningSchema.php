<?php

namespace App\Modules\Execution\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'TestRunWarning',
    required: ['code', 'message'],
    properties: [
        new OA\Property(property: 'code', type: 'string', enum: ['empty_value', 'invalid_template', 'unresolved_variable', 'step_output_pending']),
        new OA\Property(property: 'field', type: 'string', nullable: true, description: 'Config field the warning belongs to; null when it is not field-specific.'),
        new OA\Property(property: 'message', type: 'string'),
        new OA\Property(property: 'step_position', type: 'integer', description: 'Present on the flattened top-level warnings list.'),
    ],
    type: 'object',
)]
class TestRunWarningSchema {}
