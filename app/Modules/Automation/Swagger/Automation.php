<?php

namespace App\Modules\Automation\Swagger;

use OpenApi\Attributes as OA;

class Automation
{
    #[OA\Get(
        path: '/api/workflows',
        operationId: 'workflows.list',
        tags: ['Workflows'],
        summary: 'List workflows',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'trashed',
                in: 'query',
                required: false,
                description: 'Filter by soft-deleted status. Use `?trashed=true` to list only deleted workflows. Use `?trashed=false` or omit to list active/draft/paused workflows.',
                schema: new OA\Schema(type: 'string', enum: ['true', 'false', '1', '0'])
            ),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Workflow')),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
        ],
    )]
    public function index(): void {}

    #[OA\Post(
        path: '/api/workflows',
        operationId: 'workflows.create',
        tags: ['Workflows'],
        summary: 'Create a workflow in draft state',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['name'],
            properties: [
                new OA\Property(property: 'name', type: 'string', maxLength: 120),
                new OA\Property(property: 'description', type: 'string', nullable: true, maxLength: 5000),
            ],
        )),
        responses: [
            new OA\Response(response: 201, description: 'Created', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/Workflow'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
        ],
    )]
    public function store(): void {}

    #[OA\Get(
        path: '/api/workflows/{id}',
        operationId: 'workflows.show',
        tags: ['Workflows'],
        summary: 'Show a workflow including trigger and steps',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/Workflow'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function show(): void {}

    #[OA\Put(
        path: '/api/workflows/{id}',
        operationId: 'workflows.update',
        tags: ['Workflows'],
        summary: 'Update workflow name and description',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['name'],
            properties: [
                new OA\Property(property: 'name', type: 'string', maxLength: 120),
                new OA\Property(property: 'description', type: 'string', nullable: true, maxLength: 5000),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/Workflow'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
        ],
    )]
    public function update(): void {}

    #[OA\Delete(
        path: '/api/workflows/{id}',
        operationId: 'workflows.delete',
        tags: ['Workflows'],
        summary: 'Soft-delete a workflow',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string')],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function destroy(): void {}

    #[OA\Post(
        path: '/api/workflows/{id}/restore',
        operationId: 'workflows.restore',
        tags: ['Workflows'],
        summary: 'Restore a soft-deleted workflow (does not auto-activate)',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/Workflow'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function restore(): void {}

    #[OA\Post(
        path: '/api/workflows/{id}/activate',
        operationId: 'workflows.activate',
        tags: ['Workflows'],
        summary: 'Activate a workflow (draft → active) after capability validation',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Activated', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/Workflow'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 409, description: 'Cannot activate (missing trigger, invalid transition, or capability failure)', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'error', type: 'string', nullable: true, enum: ['missing_connection', 'connection_not_found_or_not_owned', 'unsupported_capability', 'missing_scopes', 'unknown_integration', 'unknown_trigger', 'unknown_action', 'incompatible_trigger']),
                    new OA\Property(property: 'context', type: 'object', nullable: true, additionalProperties: true),
                ],
            )),
        ],
    )]
    public function activate(): void {}

    #[OA\Post(
        path: '/api/workflows/{id}/pause',
        operationId: 'workflows.pause',
        tags: ['Workflows'],
        summary: 'Pause an active workflow',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Paused', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/Workflow'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 409, ref: '#/components/responses/GenericError'),
        ],
    )]
    public function pause(): void {}

    #[OA\Put(
        path: '/api/workflows/{id}/trigger',
        operationId: 'workflowTriggers.upsert',
        tags: ['Workflow Triggers'],
        summary: 'Create or replace the workflow trigger',
        description: 'The `config` object is per-trigger. The authoritative field definitions live in `GET /api/catalog`: each trigger\'s `config` map lists every field with its type, required flag, default, and Picker metadata. Fields with Picker metadata (`form_id`, `spreadsheet_id`, `folder_id`) hold stable Google resource IDs — fill them via `POST /api/picker/attach` instead of typing IDs. Draft saves accept incomplete config; `POST /api/workflows/{id}/validate` and activation enforce the required fields.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['integration_key', 'trigger_key'],
            properties: [
                new OA\Property(property: 'integration_key', type: 'string', example: 'google.forms'),
                new OA\Property(property: 'trigger_key', type: 'string', example: 'new_form_response'),
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true),
                new OA\Property(property: 'interval_minutes', type: 'integer', nullable: true, minimum: 1, maximum: 1440, description: 'Poll interval for poll triggers. The trigger runs on the first scheduler tick at or after this interval.'),
                new OA\Property(property: 'config', type: 'object', nullable: true, additionalProperties: true, description: 'Per-trigger config values. Current fields — google.forms/new_form_response: form_id (string, required, Picker: form). google.sheets/spreadsheet_changed: spreadsheet_id (string, required, Picker: spreadsheet). google.sheets/new_row_detected and row_updated: spreadsheet_id (required, Picker), sheet_name (string, required), unique_column_index (integer, required, default 0). google.drive/file_created, file_updated, new_or_updated_file_in_folder: folder_id (string, required, Picker: folder). See GET /api/catalog for the live definitions.'),
            ],
            examples: [
                new OA\Examples(example: 'formsNewResponse', summary: 'Forms — new response', value: ['integration_key' => 'google.forms', 'trigger_key' => 'new_form_response', 'connection_id' => 3, 'interval_minutes' => 5, 'config' => ['form_id' => '1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789']]),
                new OA\Examples(example: 'sheetsSpreadsheetChanged', summary: 'Sheets — spreadsheet changed', value: ['integration_key' => 'google.sheets', 'trigger_key' => 'spreadsheet_changed', 'connection_id' => 3, 'interval_minutes' => 5, 'config' => ['spreadsheet_id' => '1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789']]),
                new OA\Examples(example: 'sheetsNewRow', summary: 'Sheets — new row detected', value: ['integration_key' => 'google.sheets', 'trigger_key' => 'new_row_detected', 'connection_id' => 3, 'interval_minutes' => 5, 'config' => ['spreadsheet_id' => '1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789', 'sheet_name' => 'Sheet1', 'unique_column_index' => 0]]),
                new OA\Examples(example: 'sheetsRowUpdated', summary: 'Sheets — row updated', value: ['integration_key' => 'google.sheets', 'trigger_key' => 'row_updated', 'connection_id' => 3, 'interval_minutes' => 5, 'config' => ['spreadsheet_id' => '1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789', 'sheet_name' => 'Sheet1', 'unique_column_index' => 0]]),
                new OA\Examples(example: 'driveFileCreated', summary: 'Drive — file created', value: ['integration_key' => 'google.drive', 'trigger_key' => 'file_created', 'connection_id' => 3, 'interval_minutes' => 5, 'config' => ['folder_id' => '1AbCdEfGhIjKlMnOpQrStUvWxYz0123']]),
                new OA\Examples(example: 'driveFileUpdated', summary: 'Drive — file updated', value: ['integration_key' => 'google.drive', 'trigger_key' => 'file_updated', 'connection_id' => 3, 'interval_minutes' => 5, 'config' => ['folder_id' => '1AbCdEfGhIjKlMnOpQrStUvWxYz0123']]),
                new OA\Examples(example: 'driveNewOrUpdated', summary: 'Drive — new or updated file in folder', value: ['integration_key' => 'google.drive', 'trigger_key' => 'new_or_updated_file_in_folder', 'connection_id' => 3, 'interval_minutes' => 5, 'config' => ['folder_id' => '1AbCdEfGhIjKlMnOpQrStUvWxYz0123']]),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Upserted', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/WorkflowTrigger'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 409, description: 'Trigger/action incompatibility with existing steps', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'error', type: 'string', nullable: true, enum: ['missing_connection', 'connection_not_found_or_not_owned', 'unsupported_capability', 'missing_scopes', 'unknown_integration', 'unknown_trigger', 'unknown_action', 'incompatible_trigger']),
                    new OA\Property(property: 'context', type: 'object', nullable: true, additionalProperties: true),
                ],
            )),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
        ],
    )]
    public function upsertTrigger(): void {}

    #[OA\Delete(
        path: '/api/workflows/{id}/trigger',
        operationId: 'workflowTriggers.delete',
        tags: ['Workflow Triggers'],
        summary: 'Delete the workflow trigger',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string')],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function deleteTrigger(): void {}

    #[OA\Post(
        path: '/api/workflows/{id}/steps',
        operationId: 'workflowSteps.store',
        tags: ['Workflow Steps'],
        summary: 'Append a workflow step',
        description: 'The `config` object is per-action. The authoritative field definitions live in `GET /api/catalog`: each action\'s `config` map lists every field with its type, required flag, default, and Picker metadata. Config values may embed templates such as `{{ trigger.output.email }}` or `{{ steps.1.output.id }}` — `GET /api/workflows/{id}/variables` lists what can be referenced. Fields with Picker metadata (e.g. `spreadsheet_id`) hold stable Google resource IDs filled via `POST /api/picker/attach`. Draft saves accept incomplete config; validate and activation enforce the required fields.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['integration_key', 'action_key'],
            properties: [
                new OA\Property(property: 'integration_key', type: 'string', example: 'google.gmail'),
                new OA\Property(property: 'action_key', type: 'string', example: 'send_email'),
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true),
                new OA\Property(property: 'config', type: 'object', nullable: true, additionalProperties: true, description: 'Per-action config values; see GET /api/catalog for the field definitions of the chosen action. Examples below cover Gmail send_email, Sheets add_new_row, and Drive create_file.'),
            ],
            examples: [
                new OA\Examples(example: 'gmailSendEmail', summary: 'Gmail — send email to the form respondent', value: ['integration_key' => 'google.gmail', 'action_key' => 'send_email', 'connection_id' => 3, 'config' => ['to' => '{{ trigger.output.email }}', 'subject' => 'Your registration is confirmed', 'body' => 'Hello {{ trigger.output.name }}, thanks for registering.', 'is_html' => false]]),
                new OA\Examples(example: 'sheetsAddNewRow', summary: 'Sheets — append the form response as a row', value: ['integration_key' => 'google.sheets', 'action_key' => 'add_new_row', 'connection_id' => 3, 'config' => ['spreadsheet_id' => '1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789', 'range' => 'Sheet1!A1', 'values' => '["{{ trigger.output.email }}", "{{ trigger.output.name }}", "{{ trigger.output.phone }}", "{{ trigger.response_id }}"]']]),
                new OA\Examples(example: 'driveCreateFile', summary: 'Drive — create a text file per response', value: ['integration_key' => 'google.drive', 'action_key' => 'create_file', 'connection_id' => 3, 'config' => ['filename' => 'brooklynai-response-{{ trigger.response_id }}.txt', 'content' => 'Email: {{ trigger.output.email }}', 'mime_type' => 'text/plain']]),
            ],
        )),
        responses: [
            new OA\Response(response: 201, description: 'Created', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/WorkflowStep'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 409, description: 'Trigger/action incompatibility with workflow trigger', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'error', type: 'string', nullable: true, enum: ['missing_connection', 'connection_not_found_or_not_owned', 'unsupported_capability', 'missing_scopes', 'unknown_integration', 'unknown_trigger', 'unknown_action', 'incompatible_trigger']),
                    new OA\Property(property: 'context', type: 'object', nullable: true, additionalProperties: true),
                ],
            )),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
        ],
    )]
    public function storeStep(): void {}

    #[OA\Put(
        path: '/api/workflows/{id}/steps/{position}',
        operationId: 'workflowSteps.update',
        tags: ['Workflow Steps'],
        summary: 'Replace a workflow step at a position',
        description: 'Replaces the step\'s integration, action, connection, and config in place; the position does not change. The `config` object is per-action — see `GET /api/catalog` for the field definitions of the chosen action, and `GET /api/workflows/{id}/variables` for the templates that can be embedded. Draft saves accept incomplete config; validate and activation enforce the required fields.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'position', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['integration_key', 'action_key'],
            properties: [
                new OA\Property(property: 'integration_key', type: 'string', example: 'google.gmail'),
                new OA\Property(property: 'action_key', type: 'string', example: 'send_email'),
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true),
                new OA\Property(property: 'config', type: 'object', nullable: true, additionalProperties: true, description: 'Per-action config values; see GET /api/catalog for the field definitions of the chosen action.'),
            ],
            examples: [
                new OA\Examples(example: 'gmailSendEmail', summary: 'Gmail — send email to the form respondent', value: ['integration_key' => 'google.gmail', 'action_key' => 'send_email', 'connection_id' => 3, 'config' => ['to' => '{{ trigger.output.email }}', 'subject' => 'Your registration is confirmed', 'body' => 'Hello {{ trigger.output.name }}, thanks for registering.', 'is_html' => false]]),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/WorkflowStep'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 409, description: 'Trigger/action incompatibility with workflow trigger', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'error', type: 'string', nullable: true, enum: ['missing_connection', 'connection_not_found_or_not_owned', 'unsupported_capability', 'missing_scopes', 'unknown_integration', 'unknown_trigger', 'unknown_action', 'incompatible_trigger']),
                    new OA\Property(property: 'context', type: 'object', nullable: true, additionalProperties: true),
                ],
            )),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
        ],
    )]
    public function updateStep(): void {}

    #[OA\Delete(
        path: '/api/workflows/{id}/steps/{position}',
        operationId: 'workflowSteps.delete',
        tags: ['Workflow Steps'],
        summary: 'Delete a workflow step at a position (positions are not reindexed)',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'position', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string')],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function deleteStep(): void {}

    #[OA\Get(
        path: '/api/workflows/{id}/picker-resources',
        operationId: 'workflows.pickerResources',
        tags: ['Picker'],
        summary: 'List the Picker resources persisted in the trigger and step configs',
        description: 'What the workflow editor displays: every node\'s persisted Google resource, enriched from Drive (name, MIME type, link) where the user\'s connection can resolve it. Needs no live Picker ticket. A resource that cannot be resolved is still listed with its stored ID and `error: resource_unavailable` — one bad resource never fails the whole response.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'status', type: 'string', enum: ['ok']),
                    new OA\Property(property: 'workflow_id', type: 'integer'),
                    new OA\Property(property: 'trigger', nullable: true, properties: [
                        new OA\Property(property: 'node_type', type: 'string', enum: ['trigger']),
                        new OA\Property(property: 'node_id', type: 'integer', nullable: true, description: 'Trigger row ID.'),
                        new OA\Property(property: 'integration_key', type: 'string'),
                        new OA\Property(property: 'trigger_key', type: 'string'),
                        new OA\Property(property: 'config_key', type: 'string', nullable: true, description: 'Config key the resource ID is stored under; null when this node takes no Picker resource.'),
                        new OA\Property(property: 'resource', ref: '#/components/schemas/PickerResource', nullable: true),
                    ], type: 'object'),
                    new OA\Property(property: 'steps', type: 'array', items: new OA\Items(
                        properties: [
                            new OA\Property(property: 'node_type', type: 'string', enum: ['action']),
                            new OA\Property(property: 'node_id', type: 'integer', description: 'Step position (1-based), not the row ID.'),
                            new OA\Property(property: 'integration_key', type: 'string'),
                            new OA\Property(property: 'action_key', type: 'string'),
                            new OA\Property(property: 'config_key', type: 'string', nullable: true),
                            new OA\Property(property: 'resource', ref: '#/components/schemas/PickerResource', nullable: true),
                        ],
                        type: 'object',
                    )),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, description: 'Workflow belongs to another user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', enum: ['workflow_not_owned'])],
            )),
            new OA\Response(response: 404, description: 'Workflow not found', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', enum: ['workflow_not_found'])],
            )),
        ],
    )]
    public function pickerResources(): void {}

    #[OA\Get(
        path: '/api/workflows/{id}/variables',
        operationId: 'workflows.variables',
        tags: ['Workflows'],
        summary: 'List template variables available to a step\'s config fields',
        description: 'Mirrors what the template resolver can actually resolve: `trigger.*` paths from the trigger payload and `steps.N.output.*` paths from earlier steps\' outputs. Paths for actions without a verified output shape are deliberately absent — only the `steps.N.output` object itself is listed for them. With `?for_step=N`, only the trigger and steps before N are listed; without it, every step is listed.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'for_step', in: 'query', required: false, description: '1-based step position the variables are being picked for.', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'data', properties: [
                        new OA\Property(property: 'workflow_id', type: 'integer'),
                        new OA\Property(property: 'for_step', type: 'integer', nullable: true),
                        new OA\Property(property: 'variables', type: 'array', items: new OA\Items(ref: '#/components/schemas/WorkflowVariable')),
                    ], type: 'object'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, description: 'for_step is not a positive integer', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'for_step must be a positive integer.')],
            )),
        ],
    )]
    public function variables(): void {}

    #[OA\Post(
        path: '/api/workflows/{id}/validate',
        operationId: 'workflows.validate',
        tags: ['Workflows'],
        summary: 'Validate the saved workflow configuration without persisting or activating',
        description: 'The editor\'s pre-activation check. Always returns 200 (except 404 for a missing or not-owned workflow); validity is in the body so the editor can display every error at once. Locations are `trigger` or `step:<position>` (1-based). Checks: trigger present, known integration/trigger/action, catalog node implemented (unimplemented nodes report `not_implemented`), required fields non-empty, template syntax, and connection capability/scopes. Nothing is persisted and the workflow status does not change.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Validation result (valid or not — check `data.valid`)', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'data', properties: [
                        new OA\Property(property: 'valid', type: 'boolean'),
                        new OA\Property(property: 'errors', type: 'array', items: new OA\Items(
                            properties: [
                                new OA\Property(property: 'location', type: 'string', example: 'step:2'),
                                new OA\Property(property: 'code', type: 'string', enum: ['missing_trigger', 'unknown_integration', 'unknown_trigger', 'unknown_action', 'not_implemented', 'incompatible_trigger', 'missing_required_field', 'invalid_template', 'missing_connection', 'connection_not_found_or_not_owned', 'unsupported_capability', 'missing_scopes']),
                                new OA\Property(property: 'message', type: 'string'),
                            ],
                            type: 'object',
                        )),
                    ], type: 'object'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function validate(): void {}
}
