<?php

namespace App\Modules\Execution\Swagger;

use OpenApi\Attributes as OA;

class Execution
{
    #[OA\Post(

        path: '/api/workflows/{id}/execute',
        operationId: 'executions.run',
        tags: ['Executions'],
        summary: 'Manually execute a workflow',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            description: 'Optional. Omit the body (or send an empty object) to run with an empty trigger payload. To test with a realistic payload, use the test-run endpoints instead — they resolve Latest/Sample/Custom payloads without touching production polling.',
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'trigger_payload', type: 'object', nullable: true, additionalProperties: true, description: 'Optional trigger payload for this manual run.'),
                    new OA\Property(property: 'idempotency_key', type: 'string', nullable: true, maxLength: 191, description: 'Optional. Replaying the same key returns the original execution (200) instead of running again. Keys starting with `schedule:` or `gmail:` are reserved and rejected.'),
                ],
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Idempotent replay', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/Execution'),
                ],
            )),
            new OA\Response(response: 201, description: 'Executed', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/Execution'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, description: 'Credentials unavailable or connection not found.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'error', type: 'string', example: 'credentials_unavailable'),
                ],
            )),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 409, description: 'Workflow not executable (paused) or overlapping execution', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string')],
            )),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
        ],
    )]
    public function run(): void {}


    #[OA\Get(
        path: '/api/workflows/{id}/executions',
        operationId: 'executions.list',
        tags: ['Executions'],
        summary: 'List executions for a workflow',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'limit', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 50)),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Execution')),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function index(): void {}

    #[OA\Get(
        path: '/api/executions/{id}',
        operationId: 'executions.show',
        tags: ['Executions'],
        summary: 'Show a single execution with steps',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/Execution'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function show(): void {}

    #[OA\Post(
        path: '/api/workflows/{id}/test-run/preview',
        operationId: 'executions.testPreview',
        tags: ['Executions'],
        summary: 'Preview a dynamic test run without executing anything',
        description: 'Resolves the trigger payload for the chosen mode and every step\'s inputs against it, without invoking any handler and without creating an execution. Modes: `latest` (the most recent real trigger event, read-only — poll cursors and `next_poll_at` are never modified), `sample` (built-in sample data), `custom` (the `payload` you send; required for this mode, 64 KB max). Draft and paused workflows can be previewed. Warnings flag values that would resolve empty or fail at run time.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['mode'],
            properties: [
                new OA\Property(property: 'mode', type: 'string', enum: ['latest', 'sample', 'custom']),
                new OA\Property(property: 'payload', type: 'object', nullable: true, additionalProperties: true, description: 'Custom trigger payload. Required when `mode` is `custom`; ignored otherwise.'),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Test preview ready', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Test preview ready.'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/TestRunPreview'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, description: 'Credentials unavailable or connection not found', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'error', type: 'string', enum: ['credentials_unavailable']),
                ],
            )),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, description: 'Test run not possible, no test data, or validation failed', content: new OA\JsonContent(
                oneOf: [
                    new OA\Schema(
                        properties: [
                            new OA\Property(property: 'message', type: 'string'),
                            new OA\Property(property: 'error', type: 'string', enum: ['test_requires_trigger', 'test_requires_steps', 'test_trigger_incomplete', 'test_data_unavailable', 'test_latest_unsupported']),
                            new OA\Property(property: 'context', type: 'object', additionalProperties: true),
                        ],
                        type: 'object',
                    ),
                    new OA\Schema(ref: '#/components/schemas/ValidationError'),
                ],
            )),
        ],
    )]
    public function testPreview(): void {}

    #[OA\Post(
        path: '/api/workflows/{id}/test-run',
        operationId: 'executions.testRun',
        tags: ['Executions'],
        summary: 'Run a dynamic test execution (actions run for real)',
        description: 'Executes the workflow with a payload from the latest real event, sample data, or a custom payload (same modes as the preview). Actions run for real — emails are sent, rows are written. The execution is recorded with `trigger_source: test` and a `test:` idempotency key, and never affects production polling: poll cursors, snapshots, and `next_poll_at` are untouched. Draft and paused workflows can be test-run without activating. Preview first (`/test-run/preview`) to see resolved inputs and warnings before running.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['mode'],
            properties: [
                new OA\Property(property: 'mode', type: 'string', enum: ['latest', 'sample', 'custom']),
                new OA\Property(property: 'payload', type: 'object', nullable: true, additionalProperties: true, description: 'Custom trigger payload. Required when `mode` is `custom`; ignored otherwise.'),
            ],
        )),
        responses: [
            new OA\Response(response: 201, description: 'Test execution completed (check `data.execution.status` for the run outcome)', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'data', properties: [
                        new OA\Property(property: 'execution', ref: '#/components/schemas/Execution'),
                        new OA\Property(property: 'test', ref: '#/components/schemas/TestRunPreview'),
                    ], type: 'object'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, description: 'Credentials unavailable or connection not found', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'error', type: 'string', enum: ['credentials_unavailable']),
                ],
            )),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 409, description: 'Another execution is already running for this workflow', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string')],
            )),
            new OA\Response(response: 422, description: 'Test run not possible, no test data, or validation failed', content: new OA\JsonContent(
                oneOf: [
                    new OA\Schema(
                        properties: [
                            new OA\Property(property: 'message', type: 'string'),
                            new OA\Property(property: 'error', type: 'string', enum: ['test_requires_trigger', 'test_requires_steps', 'test_trigger_incomplete', 'test_data_unavailable', 'test_latest_unsupported']),
                            new OA\Property(property: 'context', type: 'object', additionalProperties: true),
                        ],
                        type: 'object',
                    ),
                    new OA\Schema(ref: '#/components/schemas/ValidationError'),
                ],
            )),
        ],
    )]
    public function testRun(): void {}
}
