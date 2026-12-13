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
        description: 'Draft and active workflows can execute; a PAUSED workflow returns 409. A failed run still returns 201 — judge data.status and data.error_message (credential/connection failures surface there, not as HTTP errors; there is no 403 on this endpoint).',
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
                    new OA\Property(property: 'trigger_payload', type: 'object', nullable: true, additionalProperties: true, description: 'Optional trigger payload for this manual run.', example: ['email' => 'amr@example.com', 'name' => 'Amr Sallam', 'phone' => '01001234567']),
                    new OA\Property(property: 'idempotency_key', type: 'string', nullable: true, maxLength: 191, description: 'Optional. Replaying the same key returns the original execution (200) instead of running again. Keys starting with `schedule:` or `gmail:` are reserved and rejected.', example: '3f8a2c1e-7b4d-4e9a-a1c2-5d6e7f8a9b0c'),
                ],
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Idempotent replay — the original execution is returned, nothing ran again', content: new OA\JsonContent(
                example: [
                    'message' => 'Execution already exists for this idempotency key.',
                    'data' => [
                        'id' => 30,
                        'workflow_id' => 12,
                        'status' => 'completed',
                        'trigger_source' => 'manual',
                        'trigger_payload' => ['email' => 'respondent@example.com', 'name' => 'Test Respondent'],
                        'idempotency_key' => 'manual-run-2026-12-13-001',
                        'error_message' => null,
                        'started_at' => '2026-12-13T09:05:00.000000Z',
                        'finished_at' => '2026-12-13T09:05:04.000000Z',
                        'created_at' => '2026-12-13T09:05:00.000000Z',
                        'updated_at' => '2026-12-13T09:05:04.000000Z',
                        'steps' => [],
                    ],
                ],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Execution already exists for this idempotency key.'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/Execution'),
                ],
            )),
            new OA\Response(response: 201, description: 'Executed — a failed run still returns 201; judge data.status and data.error_message', content: new OA\JsonContent(
                example: [
                    'message' => 'Workflow execution started.',
                    'data' => [
                        'id' => 30,
                        'workflow_id' => 12,
                        'status' => 'pending',
                        'trigger_source' => 'manual',
                        'trigger_payload' => ['email' => 'respondent@example.com', 'name' => 'Test Respondent'],
                        'idempotency_key' => null,
                        'error_message' => null,
                        'started_at' => null,
                        'finished_at' => null,
                        'created_at' => '2026-12-13T09:05:00.000000Z',
                        'updated_at' => '2026-12-13T09:05:04.000000Z',
                        'steps' => [],
                    ],
                ],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Workflow execution started.'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/Execution'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 409, description: 'Workflow not executable (paused) or overlapping execution', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Workflow is paused and cannot be executed.')],
            )),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')), example: ['idempotency_key' => ['The idempotency key field must not be greater than 191 characters.']]),
                ],
                type: 'object',
            )),
        ],
    )]
    public function run(): void {}


    #[OA\Get(
        path: '/api/workflows/{id}/executions',
        operationId: 'executions.list',
        tags: ['Executions'],
        summary: 'List executions for a workflow',
        description: 'Newest first. List items always carry steps: [] — fetch GET /api/executions/{id} for step detail. limit defaults to 50 (min 1, max 50); an out-of-range or non-integer limit returns 422. A trashed or not-owned workflow returns 404.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'limit', in: 'query', required: false, description: 'Default 50.', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 50, default: 50)),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Executions listed (newest first).', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Executions retrieved successfully.'),
                    new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Execution')),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')), example: ['limit' => ['The limit field must not be greater than 50.']]),
                ],
                type: 'object',
            )),
        ],
    )]
    public function index(): void {}

    #[OA\Get(
        path: '/api/executions/{id}',
        operationId: 'executions.show',
        tags: ['Executions'],
        summary: 'Show a single execution with steps',
        description: 'The only execution response that populates steps. Unknown status/trigger_source values must render with a neutral fallback, not crash.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Execution returned with steps.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Execution retrieved successfully.'),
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
                new OA\Property(property: 'mode', type: 'string', enum: ['latest', 'sample', 'custom'], example: 'custom'),
                new OA\Property(property: 'payload', type: 'object', nullable: true, additionalProperties: true, description: 'Custom trigger payload. Required when `mode` is `custom`; ignored otherwise.', example: ['email' => 'amr@example.com', 'name' => 'Amr Sallam', 'phone' => '01001234567']),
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
                    new OA\Property(property: 'message', type: 'string', example: 'Credentials unavailable.'),
                    new OA\Property(property: 'error', type: 'string', enum: ['credentials_unavailable'], example: 'credentials_unavailable'),
                ],
            )),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, description: 'Test run not possible, no test data, or validation failed', content: new OA\JsonContent(
                oneOf: [
                    new OA\Schema(
                        properties: [
                            new OA\Property(property: 'message', type: 'string', example: 'Test run is not possible.'),
                            new OA\Property(property: 'error', type: 'string', enum: ['test_requires_trigger', 'test_requires_steps', 'test_trigger_incomplete', 'test_data_unavailable', 'test_latest_unsupported'], example: 'test_requires_trigger'),
                            new OA\Property(property: 'context', type: 'object', additionalProperties: true, example: ['workflow_id' => 12, 'mode' => 'custom']),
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
                new OA\Property(property: 'mode', type: 'string', enum: ['latest', 'sample', 'custom'], example: 'custom'),
                new OA\Property(property: 'payload', type: 'object', nullable: true, additionalProperties: true, description: 'Custom trigger payload. Required when `mode` is `custom`; ignored otherwise.', example: ['email' => 'amr@example.com', 'name' => 'Amr Sallam', 'phone' => '01001234567']),
            ],
        )),
        responses: [
            new OA\Response(response: 201, description: 'Test execution completed (check `data.execution.status` for the run outcome)', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Test execution completed.'),
                    new OA\Property(property: 'data', properties: [
                        new OA\Property(property: 'execution', ref: '#/components/schemas/Execution'),
                        new OA\Property(property: 'test', ref: '#/components/schemas/TestRunPreview'),
                    ], type: 'object'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, description: 'Credentials unavailable or connection not found', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Credentials unavailable.'),
                    new OA\Property(property: 'error', type: 'string', enum: ['credentials_unavailable'], example: 'credentials_unavailable'),
                ],
            )),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 409, description: 'Another execution is already running for this workflow', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Another execution is already running for this workflow.')],
            )),
            new OA\Response(response: 422, description: 'Test run not possible, no test data, or validation failed', content: new OA\JsonContent(
                oneOf: [
                    new OA\Schema(
                        properties: [
                            new OA\Property(property: 'message', type: 'string', example: 'Test run is not possible.'),
                            new OA\Property(property: 'error', type: 'string', enum: ['test_requires_trigger', 'test_requires_steps', 'test_trigger_incomplete', 'test_data_unavailable', 'test_latest_unsupported'], example: 'test_requires_trigger'),
                            new OA\Property(property: 'context', type: 'object', additionalProperties: true, example: ['workflow_id' => 12, 'mode' => 'custom']),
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
