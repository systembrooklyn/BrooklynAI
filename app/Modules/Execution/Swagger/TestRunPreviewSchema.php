<?php

namespace App\Modules\Execution\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'TestRunPreview',
    description: 'The payload a test run would use and, per step, the config resolved against it — without invoking any handler. Warnings flag values that would fail or come out empty at run time, including empty values embedded inside larger text.',
    required: ['mode', 'payload', 'payload_source', 'steps', 'warnings'],
    properties: [
        new OA\Property(property: 'mode', type: 'string', enum: ['latest', 'sample', 'custom'], example: 'custom'),
        new OA\Property(property: 'payload', type: 'object', additionalProperties: true, description: 'The trigger payload the steps were resolved against.', example: ['email' => 'amr@example.com', 'name' => 'Amr Sallam', 'phone' => '01001234567']),
        new OA\Property(property: 'payload_source', type: 'string', nullable: true, description: 'Human-readable detail of where the payload came from (e.g. latest form response submitted ..., sample data, custom payload). Display text only; branch on mode, not on this string.', example: 'Custom payload provided in the request.'),
        new OA\Property(property: 'steps', type: 'array', items: new OA\Items(
            properties: [
                new OA\Property(property: 'position', type: 'integer', example: 1),
                new OA\Property(property: 'integration_key', type: 'string', example: 'google.gmail'),
                new OA\Property(property: 'action_key', type: 'string', example: 'send_email'),
                new OA\Property(property: 'resolved_config', type: 'object', nullable: true, additionalProperties: true, description: 'The step config with templates resolved against the test payload. NULL when resolution failed (invalid template or unresolved variable — see warnings): disable the Run button while any step has resolved_config null.', example: ['to' => 'amr@example.com', 'subject' => 'Your registration is confirmed', 'body' => 'Hello Amr Sallam, thanks for registering.', 'is_html' => false]),
                new OA\Property(property: 'warnings', type: 'array', items: new OA\Items(ref: '#/components/schemas/TestRunWarning')),
            ],
            type: 'object',
        )),
        new OA\Property(property: 'warnings', type: 'array', items: new OA\Items(ref: '#/components/schemas/TestRunWarning'), description: 'All step warnings flattened, each carrying its `step_position`.'),
    ],
    type: 'object',
)]
class TestRunPreviewSchema {}
