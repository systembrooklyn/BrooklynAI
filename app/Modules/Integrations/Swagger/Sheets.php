<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

class Sheets
{
    #[OA\Get(
        path: '/api/google-sheets',
        operationId: 'sheets.listSpreadsheets',
        tags: ['Sheets'],
        summary: 'List spreadsheets',
        description: 'Lists only app-visible spreadsheets (drive.file: created by this app or Picker-selected), newest first, max 100. Raw response, no envelope.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'connection_id', in: 'query', required: false, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Spreadsheets listed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'spreadsheets', type: 'array', items: new OA\Items(properties: [
                        new OA\Property(property: 'id', type: 'string', nullable: true, example: '1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789AbCdEfGh'),
                        new OA\Property(property: 'name', type: 'string', nullable: true, example: 'Form Responses'),
                        new OA\Property(property: 'lastModified', type: 'string', nullable: true, description: 'RFC 3339 modified time.', example: '2026-12-13T09:05:00.000Z'),
                        new OA\Property(property: 'ownerEmail', type: 'string', nullable: true, example: 'amr@example.com'),
                        new OA\Property(property: 'url', type: 'string', nullable: true, example: 'https://docs.google.com/spreadsheets/d/1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789AbCdEfGh/edit'),
                    ], type: 'object')),
                    new OA\Property(property: 'count', type: 'integer', example: 1),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found or not owned by the current user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Connection not found')],
            )),
            new OA\Response(response: 500, description: 'Sheets/Drive error', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Failed to list spreadsheets.'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Upstream Google API error.'),
                ],
            )),
        ],
    )]
    public function listSpreadsheets(): void {}

    #[OA\Get(
        path: '/api/google-sheets/{id}',
        operationId: 'sheets.getSpreadsheet',
        tags: ['Sheets'],
        summary: 'Get a spreadsheet and its sheets',
        description: 'Raw response, no envelope. Note: upstream Google failures on this endpoint also return 404 (message Failed to get spreadsheet), not only connection failures.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Google spreadsheet ID (from Picker attach/picker-resources, never typed by the user).', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'connection_id', in: 'query', required: false, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Spreadsheet returned with its sheets.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'id', type: 'string', nullable: true, example: '1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789AbCdEfGh'),
                    new OA\Property(property: 'title', type: 'string', nullable: true, example: 'Form Responses'),
                    new OA\Property(property: 'url', type: 'string', nullable: true, example: 'https://docs.google.com/spreadsheets/d/1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789AbCdEfGh/edit'),
                    new OA\Property(property: 'sheets', type: 'array', items: new OA\Items(properties: [
                        new OA\Property(property: 'id', type: 'integer', nullable: true, description: 'Sheet/tab id (use as sheet_id when deleting).', example: 0),
                        new OA\Property(property: 'title', type: 'string', nullable: true, example: 'Sheet1'),
                        new OA\Property(property: 'index', type: 'integer', nullable: true, example: 0),
                    ], type: 'object')),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found/not owned, or upstream Google failure', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Failed to get spreadsheet'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Upstream Google API error.'),
                ],
            )),
        ],
    )]
    public function getSpreadsheet(): void {}

    #[OA\Post(
        path: '/api/google-sheets/{id}',
        operationId: 'sheets.addSheet',
        tags: ['Sheets'],
        summary: 'Add a sheet/tab',
        description: 'Creates a new sheet/tab with the given title. Raw response, no BrooklynAi envelope: the body is a single message field confirming the write — there is no data object to read, so re-fetch GET /api/google-sheets/{id} if the client needs the resulting tab list or the new tab id. Always send the explicit connection_id (see its description). No idempotency key is documented for this endpoint: if the request times out, re-fetch the spreadsheet and check whether the tab already exists before retrying, so a duplicate tab is not created.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Google spreadsheet ID (from Picker attach/picker-resources, never typed by the user).', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['title'],
            properties: [
                new OA\Property(property: 'title', type: 'string', maxLength: 100, example: 'Responses'),
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true, minimum: 1, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', example: 3),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Sheet/tab added.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Sheet added successfully.'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found or not owned by the current user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Connection not found')],
            )),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')), example: ['title' => ['The title field is required.']]),
                ],
                type: 'object',
            )),
            new OA\Response(response: 500, description: 'Sheets error', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Failed to add sheet.'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Upstream Google API error.'),
                ],
            )),
        ],
    )]
    public function addSheet(): void {}

    #[OA\Delete(
        path: '/api/google-sheets/{id}',
        operationId: 'sheets.deleteSheet',
        tags: ['Sheets'],
        summary: 'Delete a sheet/tab',
        description: 'DELETE carries a JSON body on deleteSheet — send Content-Type: application/json with the body. Raw response, no envelope.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Google spreadsheet ID (from Picker attach/picker-resources, never typed by the user).', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['sheet_id'],
            properties: [
                new OA\Property(property: 'sheet_id', type: 'integer', description: 'Numeric sheet/tab id from GET spreadsheet, not the title.', example: 0),
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true, minimum: 1, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', example: 3),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Sheet/tab deleted.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Sheet deleted successfully.'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found or not owned by the current user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Connection not found')],
            )),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')), example: ['sheet_id' => ['The sheet id field is required.']]),
                ],
                type: 'object',
            )),
            new OA\Response(response: 500, description: 'Sheets error', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Failed to delete sheet.'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Upstream Google API error.'),
                ],
            )),
        ],
    )]
    public function deleteSheet(): void {}

    #[OA\Get(
        path: '/api/google-sheets/{id}/data',
        operationId: 'sheets.getData',
        tags: ['Sheets'],
        summary: 'Read values from a range',
        description: 'Raw response, no envelope. values is an array of rows (arrays of cell values); empty trailing cells are omitted by Google.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Google spreadsheet ID (from Picker attach/picker-resources, never typed by the user).', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'range', in: 'query', required: true, description: 'A1 range, e.g. Sheet1!A1:D10.', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'connection_id', in: 'query', required: false, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Range values returned.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'range', type: 'string', description: 'Echo of the requested range.', example: 'Sheet1!A1:D2'),
                    new OA\Property(property: 'values', type: 'array', items: new OA\Items(type: 'array', items: new OA\Items), example: [['Email', 'Name', 'Phone', 'Response ID'], ['amr@example.com', 'Amr Sallam', '01001234567', '30']]),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found or not owned by the current user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Connection not found')],
            )),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')), example: ['range' => ['The range field is required.']]),
                ],
                type: 'object',
            )),
            new OA\Response(response: 500, description: 'Sheets error', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Failed to read range values.'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Upstream Google API error.'),
                ],
            )),
        ],
    )]
    public function getData(): void {}

    #[OA\Put(
        path: '/api/google-sheets/{id}/data',
        operationId: 'sheets.updateData',
        tags: ['Sheets'],
        summary: 'Update values in a range',
        description: 'Writes values into the given A1 range, replacing the cells it covers. Raw response, no BrooklynAi envelope: the body is a single message field confirming the write — there is no data object to read, so re-read the range with GET /api/google-sheets/{id}/data if the client needs to confirm the resulting cells. Always send the explicit connection_id (see its description). Re-sending the same range and values writes the same cells again, so a retry after a timeout does not add rows; still re-read first if another writer may have changed the range in between.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Google spreadsheet ID (from Picker attach/picker-resources, never typed by the user).', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['range', 'values'],
            properties: [
                new OA\Property(property: 'range', type: 'string', example: 'Sheet1!A2:D2'),
                new OA\Property(property: 'values', type: 'array', items: new OA\Items(type: 'array', items: new OA\Items), example: [['amr@example.com', 'Amr Sallam', '01001234567', '30']]),
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true, minimum: 1, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', example: 3),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Range values updated.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Range values updated successfully.'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found or not owned by the current user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Connection not found')],
            )),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')), example: ['range' => ['The range field is required.']]),
                ],
                type: 'object',
            )),
            new OA\Response(response: 500, description: 'Sheets error', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Failed to update range values.'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Upstream Google API error.'),
                ],
            )),
        ],
    )]
    public function updateData(): void {}

    #[OA\Post(
        path: '/api/google-sheets/{id}/data',
        operationId: 'sheets.appendData',
        tags: ['Sheets'],
        summary: 'Append values to a range',
        description: 'Appends values after the existing data in the given A1 range. Raw response, no BrooklynAi envelope: the body is a single message field confirming the write — there is no data object to read, so re-read the range with GET /api/google-sheets/{id}/data if the client needs the resulting rows. Always send the explicit connection_id (see its description). No idempotency key is documented for this endpoint: if the request times out, re-read the range before retrying, because a blind retry appends the same values a second time.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Google spreadsheet ID (from Picker attach/picker-resources, never typed by the user).', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['range', 'values'],
            properties: [
                new OA\Property(property: 'range', type: 'string', example: 'Sheet1!A1:D1'),
                new OA\Property(property: 'values', type: 'array', items: new OA\Items(type: 'array', items: new OA\Items), example: [['amr@example.com', 'Amr Sallam', '01001234567', '30']]),
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true, minimum: 1, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', example: 3),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Values appended to the range.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Values appended successfully.'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found or not owned by the current user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Connection not found')],
            )),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')), example: ['values' => ['The values field is required.']]),
                ],
                type: 'object',
            )),
            new OA\Response(response: 500, description: 'Sheets error', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Failed to append values.'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Upstream Google API error.'),
                ],
            )),
        ],
    )]
    public function appendData(): void {}

    #[OA\Delete(
        path: '/api/google-sheets/{id}/data',
        operationId: 'sheets.clearData',
        tags: ['Sheets'],
        summary: 'Clear values in a range',
        description: 'DELETE carries a JSON body — send Content-Type: application/json with the body. Raw response, no envelope.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Google spreadsheet ID (from Picker attach/picker-resources, never typed by the user).', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['range'],
            properties: [
                new OA\Property(property: 'range', type: 'string', example: 'Sheet1!A2:D2'),
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true, minimum: 1, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', example: 3),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Range values cleared.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Range values cleared successfully.'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found or not owned by the current user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Connection not found')],
            )),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')), example: ['range' => ['The range field is required.']]),
                ],
                type: 'object',
            )),
            new OA\Response(response: 500, description: 'Sheets error', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Failed to clear range values.'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Upstream Google API error.'),
                ],
            )),
        ],
    )]
    public function clearData(): void {}

    #[OA\Post(
        path: '/api/google-sheets/{id}/append-under-header',
        operationId: 'sheets.appendRowByHeaders',
        tags: ['Sheets'],
        summary: 'Append a row mapped by header names',
        description: 'Maps data keys to the sheet header row (case-insensitive) and writes the next empty row. An unknown header name fails with 500. Raw response, no envelope.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Google spreadsheet ID (from Picker attach/picker-resources, never typed by the user).', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['sheet_name', 'data'],
            properties: [
                new OA\Property(property: 'sheet_name', type: 'string', example: 'Sheet1'),
                new OA\Property(property: 'data', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'string', nullable: true), description: 'Header name -> cell value map.', example: ['Email' => 'amr@example.com', 'Name' => 'Amr Sallam', 'Phone' => '01001234567']),
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true, minimum: 1, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', example: 3),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Row appended by header mapping.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Row appended successfully.'),
                    new OA\Property(property: 'row', type: 'integer', description: '1-based row number written.', example: 2),
                    new OA\Property(property: 'range', type: 'string', example: 'Sheet1!A2:C2'),
                    new OA\Property(property: 'values', type: 'array', items: new OA\Items, description: 'Row values in column order.', example: ['amr@example.com', 'Amr Sallam', '01001234567']),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found or not owned by the current user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Connection not found')],
            )),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')), example: ['sheet_name' => ['The sheet name field is required.']]),
                ],
                type: 'object',
            )),
            new OA\Response(response: 500, description: 'Sheets error (incl. unknown header name)', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Failed to append row.'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Upstream Google API error.'),
                ],
            )),
        ],
    )]
    public function appendRowByHeaders(): void {}
}
