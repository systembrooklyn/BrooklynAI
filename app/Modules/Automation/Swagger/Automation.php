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
        description: 'List items always carry trigger: null and steps: [] (only GET /api/workflows/{id} populates them). Send only ?trashed=true for the deleted-flows list or omit the parameter for live workflows; the server also accepts trashed=false/1/0, and any other value returns 422.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'trashed',
                in: 'query',
                required: false,
                description: 'Client rule: send trashed=true for deleted workflows only, otherwise omit. Server also accepts false/1/0; any other value is 422.',
                schema: new OA\Schema(type: 'string', enum: ['true', 'false', '1', '0'])
            ),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Workflows listed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Workflows retrieved successfully.'),
                    new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Workflow')),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')), example: ['trashed' => ['The selected trashed is invalid.']]),
                ],
                type: 'object',
            )),
        ],
    )]
    public function index(): void {}

    #[OA\Post(
        path: '/api/workflows',
        operationId: 'workflows.create',
        tags: ['Workflows'],
        summary: 'Create a workflow in draft state',
        description: 'Response trigger is null and steps is [] (nothing saved yet). Fetch GET /api/workflows/{id} for the editor state.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['name'],
            properties: [
                new OA\Property(property: 'name', type: 'string', maxLength: 120, example: 'Form responses to Gmail'),
                new OA\Property(property: 'description', type: 'string', nullable: true, maxLength: 5000, example: 'Emails the respondent and logs the response to a sheet.'),
            ],
        )),
        responses: [
            new OA\Response(response: 201, description: 'Workflow created.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Workflow created successfully.'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/Workflow'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')), example: ['name' => ['The name field is required.']]),
                ],
                type: 'object',
            )),
        ],
    )]
    public function store(): void {}

    #[OA\Get(
        path: '/api/workflows/{id}',
        operationId: 'workflows.show',
        tags: ['Workflows'],
        summary: 'Show a workflow including trigger and steps',
        description: 'The ONLY workflow response that populates trigger and steps. A trashed workflow returns 404 here (restore it from the trashed list first).',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Workflow returned with trigger and steps.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Workflow retrieved successfully.'),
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
        summary: 'Update workflow name and description (full replace)',
        description: 'Full replace, not a patch: name is required on every call and an omitted/null description ERASES the stored description — always send both current values. Response trigger is null and steps is []; re-fetch the detail instead of rendering from this response.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['name'],
            properties: [
                new OA\Property(property: 'name', type: 'string', maxLength: 120, example: 'Form responses to Gmail'),
                new OA\Property(property: 'description', type: 'string', nullable: true, maxLength: 5000, example: 'Emails the respondent and logs the response to a sheet.'),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Workflow updated.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Workflow updated successfully.'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/Workflow'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')), example: ['name' => ['The name field is required.']]),
                ],
                type: 'object',
            )),
        ],
    )]
    public function update(): void {}

    #[OA\Delete(
        path: '/api/workflows/{id}',
        operationId: 'workflows.delete',
        tags: ['Workflows'],
        summary: 'Soft-delete (trash) a workflow',
        description: 'Moves the workflow to the trashed list (?trashed=true); it can be restored. Message-only response, no data.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Workflow moved to trash.', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Workflow moved to trash.')],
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
        description: 'Restoring a workflow that is not trashed is a harmless no-op returning 200 with the workflow unchanged. Status is preserved (never auto-activated). Response trigger is null and steps is []; re-fetch the detail.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Workflow restored (status preserved, not auto-activated).', content: new OA\JsonContent(
                example: [
                    'message' => 'Workflow restored successfully.',
                    'data' => [
                        'id' => 12,
                        'name' => 'Form responses to Gmail',
                        'description' => null,
                        'status' => 'draft',
                        'created_at' => '2026-12-01T10:15:30.000000Z',
                        'updated_at' => '2026-12-13T09:00:00.000000Z',
                        'deleted_at' => null,
                        'trigger' => null,
                        'steps' => [],
                    ],
                ],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Workflow restored successfully.'),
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
        summary: 'Activate a workflow (draft/paused → active)',
        description: 'WARNING — activation does NOT validate required fields or template syntax. The client MUST call POST /api/workflows/{id}/validate first and block activation while data.valid is false; otherwise an incomplete workflow goes live and fails at run time. Activation checks only: trigger present, valid status transition, and connection capability/scopes (409 CapabilityError, incl. not_implemented). Zero steps is allowed. Response trigger is null and steps is []. After activation the trigger is due on the next scheduler tick (~5 minutes), not instantly.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Workflow activated.', content: new OA\JsonContent(
                example: [
                    'message' => 'Workflow activated successfully.',
                    'data' => [
                        'id' => 12,
                        'name' => 'Form responses to Gmail',
                        'description' => null,
                        'status' => 'active',
                        'created_at' => '2026-12-01T10:15:30.000000Z',
                        'updated_at' => '2026-12-13T09:00:00.000000Z',
                        'deleted_at' => null,
                        'trigger' => null,
                        'steps' => [],
                    ],
                ],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Workflow activated successfully.'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/Workflow'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 409, description: 'Cannot activate: capability failure ({message, error, context}, error incl. not_implemented) or message-only (missing trigger / invalid transition)', content: new OA\JsonContent(
                oneOf: [
                    new OA\Schema(ref: '#/components/schemas/CapabilityError'),
                    new OA\Schema(
                        properties: [new OA\Property(property: 'message', type: 'string', example: 'Workflow cannot be activated.')],
                        type: 'object',
                    ),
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
        description: 'Response trigger is null and steps is []. Pausing a non-active workflow returns 409 message-only.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Workflow paused.', content: new OA\JsonContent(
                example: [
                    'message' => 'Workflow paused successfully.',
                    'data' => [
                        'id' => 12,
                        'name' => 'Form responses to Gmail',
                        'description' => null,
                        'status' => 'paused',
                        'created_at' => '2026-12-01T10:15:30.000000Z',
                        'updated_at' => '2026-12-13T09:00:00.000000Z',
                        'deleted_at' => null,
                        'trigger' => null,
                        'steps' => [],
                    ],
                ],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Workflow paused successfully.'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/Workflow'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 409, description: 'Invalid transition (workflow is not active)', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Workflow is not active.')],
            )),
        ],
    )]
    public function pause(): void {}

    #[OA\Put(
        path: '/api/workflows/{id}/trigger',
        operationId: 'workflowTriggers.upsert',
        tags: ['Workflow Triggers'],
        summary: 'Create or replace the workflow trigger',
        description: 'The `config` object is per-trigger. The authoritative field definitions live in `GET /api/catalog`: each trigger\'s `config` map lists every field with its type, required flag, default, and Picker metadata. Fields with Picker metadata (`form_id`, `spreadsheet_id`, `folder_id`) hold stable Google resource IDs — fill them via `POST /api/picker/attach` instead of typing IDs. Draft saves accept incomplete config; only `POST /api/workflows/{id}/validate` enforces the required fields (activation does NOT — validate first and block). DRIVE ROOT DANCE: Drive triggers require config.folder_id at save time, but attach needs the trigger row id first — on a brand-new Drive trigger, save once with config {folder_id: root} only to create the row (data.id), immediately run the Picker attach for the chosen folder, then save again with the attached folder id. Never validate/activate with the temporary root value unless the user actually chose Drive root; if the user cancels the Picker after that first save, delete the trigger so no temporary trigger remains. The same save-first rule applies to any trigger with an empty Picker field: first Save stays on the form, stores data.id, enables Select, attach, then Save again.',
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
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true, example: 3),
                new OA\Property(property: 'interval_minutes', type: 'integer', nullable: true, minimum: 1, maximum: 1440, description: 'Poll interval for poll triggers. The trigger runs on the first scheduler tick at or after this interval.', example: 5),
                new OA\Property(property: 'config', type: 'object', nullable: true, additionalProperties: true, description: 'Per-trigger config values. Current fields — google.forms/new_form_response: form_id (string, required, Picker: form). google.sheets/spreadsheet_changed: spreadsheet_id (string, required, Picker: spreadsheet). google.sheets/new_row_detected and row_updated: spreadsheet_id (required, Picker), sheet_name (string, required), unique_column_index (integer, required, default 0). google.drive/file_created, file_updated, new_or_updated_file_in_folder: folder_id (string, required, Picker: folder). See GET /api/catalog for the live definitions.', example: ['form_id' => '1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789']),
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
            new OA\Response(response: 200, description: 'Trigger saved.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Workflow trigger saved successfully.'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/WorkflowTrigger'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 409, description: 'Capability/compatibility failure ({message, error, context}, error incl. not_implemented)', content: new OA\JsonContent(
                oneOf: [
                    new OA\Schema(ref: '#/components/schemas/CapabilityError'),
                    new OA\Schema(
                        properties: [new OA\Property(property: 'message', type: 'string', example: 'Capability check failed.')],
                        type: 'object',
                    ),
                ],
            )),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')), example: ['integration_key' => ['The integration key field is required.']]),
                ],
                type: 'object',
            )),
        ],
    )]
    public function upsertTrigger(): void {}

    #[OA\Delete(
        path: '/api/workflows/{id}/trigger',
        operationId: 'workflowTriggers.delete',
        tags: ['Workflow Triggers'],
        summary: 'Delete the workflow trigger',
        description: 'Message-only response. Also use this to clean up a temporary Drive root trigger after a cancelled Picker flow.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Trigger deleted.', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Workflow trigger deleted successfully.')],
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
        description: 'The `config` object is per-action. The authoritative field definitions live in `GET /api/catalog`: each action\'s `config` map lists every field with its type, required flag, default, and Picker metadata. Config values may embed templates such as `{{ trigger.output.email }}` or `{{ steps.1.output.id }}` — `GET /api/workflows/{id}/variables` lists what can be referenced. Fields with Picker metadata (e.g. `spreadsheet_id`) hold stable Google resource IDs filled via `POST /api/picker/attach`. Draft saves accept incomplete config; only validate enforces the required fields (activation does NOT — validate first and block). Creating a step persists it immediately; there is no cancel cleanup endpoint. Empty config may come back as [] instead of {}.',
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
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true, example: 3),
                new OA\Property(property: 'config', type: 'object', nullable: true, additionalProperties: true, description: 'Per-action config values; see GET /api/catalog for the field definitions of the chosen action. Examples below cover Gmail send_email, Sheets add_new_row, and Drive create_file.', example: ['to' => '{{ trigger.output.email }}', 'subject' => 'Your registration is confirmed', 'body' => 'Hello {{ trigger.output.name }}, thanks for registering.', 'is_html' => false]),
            ],
            examples: [
                new OA\Examples(example: 'gmailSendEmail', summary: 'Gmail — send email to the form respondent', value: ['integration_key' => 'google.gmail', 'action_key' => 'send_email', 'connection_id' => 3, 'config' => ['to' => '{{ trigger.output.email }}', 'subject' => 'Your registration is confirmed', 'body' => 'Hello {{ trigger.output.name }}, thanks for registering.', 'is_html' => false]]),
                new OA\Examples(example: 'sheetsAddNewRow', summary: 'Sheets — append the form response as a row', value: ['integration_key' => 'google.sheets', 'action_key' => 'add_new_row', 'connection_id' => 3, 'config' => ['spreadsheet_id' => '1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789', 'range' => 'Sheet1!A1', 'values' => '["{{ trigger.output.email }}", "{{ trigger.output.name }}", "{{ trigger.output.phone }}", "{{ trigger.response_id }}"]']]),
                new OA\Examples(example: 'driveCreateFile', summary: 'Drive — create a text file per response', value: ['integration_key' => 'google.drive', 'action_key' => 'create_file', 'connection_id' => 3, 'config' => ['filename' => 'brooklynai-response-{{ trigger.response_id }}.txt', 'content' => 'Email: {{ trigger.output.email }}', 'mime_type' => 'text/plain']]),
            ],
        )),
        responses: [
            new OA\Response(response: 201, description: 'Step created.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Workflow step created successfully.'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/WorkflowStep'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 409, description: 'Capability/compatibility failure ({message, error, context}, error incl. not_implemented)', content: new OA\JsonContent(
                oneOf: [
                    new OA\Schema(ref: '#/components/schemas/CapabilityError'),
                    new OA\Schema(
                        properties: [new OA\Property(property: 'message', type: 'string', example: 'Capability check failed.')],
                        type: 'object',
                    ),
                ],
            )),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')), example: ['integration_key' => ['The integration key field is required.']]),
                ],
                type: 'object',
            )),
        ],
    )]
    public function storeStep(): void {}

    #[OA\Put(
        path: '/api/workflows/{id}/steps/{position}',
        operationId: 'workflowSteps.update',
        tags: ['Workflow Steps'],
        summary: 'Replace a workflow step at a position',
        description: 'Replaces the step\'s integration, action, connection, and config in place; the position does not change. The `config` object is per-action — see `GET /api/catalog` for the field definitions of the chosen action, and `GET /api/workflows/{id}/variables` for the templates that can be embedded. Draft saves accept incomplete config; only validate enforces the required fields (activation does NOT — validate first and block). Creating a step persists it immediately; there is no cancel cleanup endpoint. Empty config may come back as [] instead of {}.',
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
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true, example: 3),
                new OA\Property(property: 'config', type: 'object', nullable: true, additionalProperties: true, description: 'Per-action config values; see GET /api/catalog for the field definitions of the chosen action.', example: ['to' => '{{ trigger.output.email }}', 'subject' => 'Your registration is confirmed', 'body' => 'Hello {{ trigger.output.name }}, thanks for registering.', 'is_html' => false]),
            ],
            examples: [
                new OA\Examples(example: 'gmailSendEmail', summary: 'Gmail — send email to the form respondent', value: ['integration_key' => 'google.gmail', 'action_key' => 'send_email', 'connection_id' => 3, 'config' => ['to' => '{{ trigger.output.email }}', 'subject' => 'Your registration is confirmed', 'body' => 'Hello {{ trigger.output.name }}, thanks for registering.', 'is_html' => false]]),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Step replaced at the same position.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Workflow step updated successfully.'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/WorkflowStep'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 409, description: 'Capability/compatibility failure ({message, error, context}, error incl. not_implemented)', content: new OA\JsonContent(
                oneOf: [
                    new OA\Schema(ref: '#/components/schemas/CapabilityError'),
                    new OA\Schema(
                        properties: [new OA\Property(property: 'message', type: 'string', example: 'Capability check failed.')],
                        type: 'object',
                    ),
                ],
            )),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')), example: ['action_key' => ['The action key field is required.']]),
                ],
                type: 'object',
            )),
        ],
    )]
    public function updateStep(): void {}

    #[OA\Delete(
        path: '/api/workflows/{id}/steps/{position}',
        operationId: 'workflowSteps.delete',
        tags: ['Workflow Steps'],
        summary: 'Delete a workflow step at a position (positions are not reindexed)',
        description: 'Deletes the step at the given 1-based position. Positions are NOT reindexed: the remaining steps keep their current positions, so a gap remains where the deleted step was — re-fetch GET /api/workflows/{id} and render the editor from the saved state instead of assuming consecutive positions. Message-only response, no data. An unknown workflow id or step position returns 404.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'position', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Step deleted.', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Workflow step deleted successfully.')],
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
        description: 'What the workflow editor displays: every node\'s persisted Google resource, enriched from Drive (name, MIME type, link) where the user\'s connection can resolve it. Needs no live Picker ticket. A resource that cannot be resolved is still listed with its stored ID and `error: resource_unavailable` — one bad resource never fails the whole response. Edge shapes: no trigger saved -> trigger is null; a node that takes no Picker resource -> config_key null and resource null; each node carries at most one Picker resource (config_key names it). No message/data envelope: {status: ok, workflow_id, trigger, steps}.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Persisted Picker resources listed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'status', type: 'string', enum: ['ok'], example: 'ok'),
                    new OA\Property(property: 'workflow_id', type: 'integer', example: 12),
                    new OA\Property(property: 'trigger', nullable: true, properties: [
                        new OA\Property(property: 'node_type', type: 'string', enum: ['trigger'], example: 'trigger'),
                        new OA\Property(property: 'node_id', type: 'integer', nullable: true, description: 'Trigger row ID.', example: 5),
                        new OA\Property(property: 'integration_key', type: 'string', example: 'google.forms'),
                        new OA\Property(property: 'trigger_key', type: 'string', example: 'new_form_response'),
                        new OA\Property(property: 'config_key', type: 'string', nullable: true, description: 'Config key the resource ID is stored under; null when this node takes no Picker resource.', example: 'form_id'),
                        new OA\Property(property: 'resource', ref: '#/components/schemas/PickerResource', nullable: true),
                    ], type: 'object'),
                    new OA\Property(property: 'steps', type: 'array', items: new OA\Items(
                        properties: [
                            new OA\Property(property: 'node_type', type: 'string', enum: ['action'], example: 'action'),
                            new OA\Property(property: 'node_id', type: 'integer', description: 'Step position (1-based), not the row ID.', example: 1),
                            new OA\Property(property: 'integration_key', type: 'string', example: 'google.sheets'),
                            new OA\Property(property: 'action_key', type: 'string', example: 'add_new_row'),
                            new OA\Property(property: 'config_key', type: 'string', nullable: true, example: 'spreadsheet_id'),
                            new OA\Property(property: 'resource', ref: '#/components/schemas/PickerResource', nullable: true),
                        ],
                        type: 'object',
                    )),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, description: 'Workflow belongs to another user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', enum: ['workflow_not_owned'], example: 'workflow_not_owned')],
            )),
            new OA\Response(response: 404, description: 'Workflow not found', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', enum: ['workflow_not_found'], example: 'workflow_not_found')],
            )),
        ],
    )]
    public function pickerResources(): void {}

    #[OA\Get(
        path: '/api/workflows/{id}/variables',
        operationId: 'workflows.variables',
        tags: ['Workflows'],
        summary: 'List template variables available to a step\'s config fields',
        description: 'Mirrors what the template resolver can actually resolve: `trigger.*` paths from the trigger payload and `steps.N.output.*` paths from earlier steps\' outputs. Paths for actions without a verified output shape are deliberately absent — only the `steps.N.output` object itself is listed for them. INSERTABILITY: root paths (trigger, steps.N.output) and object/array-typed variables are reference-only, never insertable — {{ trigger }} is invalid (a field path is required) and embedding an object/array in text fails at execution. Pick scalar variables only. With `?for_step=N`, only the trigger and steps before N are listed (call it when a step form opens, for that position); without it, every step is listed. No message field: {data: {workflow_id, for_step, variables}}.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'for_step', in: 'query', required: false, description: '1-based step position the variables are being picked for.', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Template variables listed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'data', properties: [
                        new OA\Property(property: 'workflow_id', type: 'integer', example: 12),
                        new OA\Property(property: 'for_step', type: 'integer', nullable: true, example: 2),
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
        description: 'The editor\'s MANDATORY pre-activation check (activation itself skips required-field and template checks — block Activate while data.valid is false). Always returns 200 (except 404 for a missing or not-owned workflow); validity is in the body so the editor can display every error at once. Locations are `trigger` or `step:<position>` (1-based). Checks: trigger present, known integration/trigger/action, catalog node implemented (unimplemented nodes report `not_implemented`), required fields non-empty, template syntax, and connection capability/scopes. Nothing is persisted and the workflow status does not change.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Validation result (valid or not — check `data.valid`)', content: new OA\JsonContent(
                examples: [
                    new OA\Examples(example: 'validWorkflow', summary: 'Workflow is valid — Activate may be enabled', value: ['data' => ['valid' => true, 'errors' => []]]),
                    new OA\Examples(example: 'invalidWorkflow', summary: 'Workflow is invalid — block Activate and show every error', value: ['data' => ['valid' => false, 'errors' => [['location' => 'trigger', 'code' => 'missing_trigger', 'message' => 'Workflow has no trigger.'], ['location' => 'step:2', 'code' => 'missing_required_field', 'message' => 'A required field is empty.']]]]),
                ],
                properties: [
                    new OA\Property(property: 'data', properties: [
                        new OA\Property(property: 'valid', type: 'boolean', example: true),
                        new OA\Property(property: 'errors', type: 'array', items: new OA\Items(
                            properties: [
                                new OA\Property(property: 'location', type: 'string', example: 'step:2'),
                                new OA\Property(property: 'code', type: 'string', enum: ['missing_trigger', 'unknown_integration', 'unknown_trigger', 'unknown_action', 'not_implemented', 'incompatible_trigger', 'missing_required_field', 'invalid_template', 'missing_connection', 'connection_not_found_or_not_owned', 'unsupported_capability', 'missing_scopes'], example: 'missing_required_field'),
                                new OA\Property(property: 'message', type: 'string', example: 'A required field is empty.'),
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
