<?php

namespace App\Modules\Execution\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'TestRunPreview',
    description: 'The payload a test run would use and, per step, the config resolved against it — without invoking any handler. Warnings flag values that would fail or come out empty at run time, including empty values embedded inside larger text.',
    required: ['mode', 'payload', 'payload_source', 'steps', 'warnings'],
    properties: [
        new OA\Property(property: 'mode', type: 'string', enum: ['latest', 'sample', 'custom']),
        new OA\Property(property: 'payload', type: 'object', additionalProperties: true, description: 'The trigger payload the steps were resolved against.'),
        new OA\Property(property: 'payload_source', type: 'string', description: 'Where the payload came from (e.g. the latest real event, sample data, or the custom payload).'),
        new OA\Property(property: 'steps', type: 'array', items: new OA\Items(
            properties: [
                new OA\Property(property: 'position', type: 'integer'),
                new OA\Property(property: 'integration_key', type: 'string'),
                new OA\Property(property: 'action_key', type: 'string'),
                new OA\Property(property: 'resolved_config', type: 'object', additionalProperties: true, description: 'The step config with templates resolved against the test payload.'),
                new OA\Property(property: 'warnings', type: 'array', items: new OA\Items(ref: '#/components/schemas/TestRunWarning')),
            ],
            type: 'object',
        )),
        new OA\Property(property: 'warnings', type: 'array', items: new OA\Items(ref: '#/components/schemas/TestRunWarning'), description: 'All step warnings flattened, each carrying its `step_position`.'),
    ],
    type: 'object',
)]
class TestRunPreviewSchema {}
