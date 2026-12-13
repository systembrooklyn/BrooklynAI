<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

class Docs
{
    #[OA\Get(
        path: '/api/google/docs',
        operationId: 'docs.list',
        tags: ['Docs (NOT LIVE)'],
        summary: 'List Google Docs',
        description: 'DO NOT BUILD / NOT LIVE — deprecated reference only. Current Google consent grants only openid/email/profile, drive.file and gmail.send; this will fail until a backend delta announces new scopes/handlers. Raw response: {message, data: [...]}.',
        deprecated: true,
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'connection_id', in: 'query', required: false, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 12)),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Google Docs listed (NOT LIVE — do not build).', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Google Docs retrieved successfully.'),
                    new OA\Property(property: 'data', type: 'array', items: new OA\Items(properties: [
                        new OA\Property(property: 'id', type: 'string', nullable: true, example: '1aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789abcdE'),
                        new OA\Property(property: 'name', type: 'string', nullable: true, example: 'Project Proposal'),
                        new OA\Property(property: 'lastModified', type: 'string', nullable: true, example: '2026-12-10T14:30:00Z'),
                        new OA\Property(property: 'ownerEmail', type: 'string', nullable: true, example: 'owner@example.com'),
                        new OA\Property(property: 'url', type: 'string', nullable: true, example: 'https://docs.google.com/document/d/1aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789abcdE/edit'),
                    ], type: 'object'), example: [['id' => '1aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789abcdE', 'name' => 'Project Proposal', 'lastModified' => '2026-12-10T14:30:00Z', 'ownerEmail' => 'owner@example.com', 'url' => 'https://docs.google.com/document/d/1aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789abcdE/edit']]),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found or not owned by the current user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Connection not found')],
            )),
            new OA\Response(response: 500, description: 'Unhandled server/Google error (body is not a client contract; show your own error text)', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Server error'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Google API request failed.'),
                ],
            )),
        ],
    )]
    public function list(): void {}

    #[OA\Post(
        path: '/api/google/docs',
        operationId: 'docs.create',
        tags: ['Docs (NOT LIVE)'],
        summary: 'Create a Google Doc',
        description: 'DO NOT BUILD / NOT LIVE — deprecated reference only. Current Google consent grants only openid/email/profile, drive.file and gmail.send; this will fail until a backend delta announces new scopes/handlers. Raw response, no envelope. title defaults to Untitled Document.',
        deprecated: true,
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'title', type: 'string', nullable: true, maxLength: 255, example: 'Project Proposal'),
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true, minimum: 1, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', example: 12),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Google Doc created (NOT LIVE — do not build).', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'id', type: 'string', nullable: true, example: '1aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789abcdE'),
                    new OA\Property(property: 'title', type: 'string', nullable: true, example: 'Project Proposal'),
                    new OA\Property(property: 'url', type: 'string', nullable: true, example: 'https://docs.google.com/document/d/1aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789abcdE/edit'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found or not owned by the current user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Connection not found')],
            )),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(
                        property: 'errors',
                        type: 'object',
                        additionalProperties: new OA\AdditionalProperties(
                            type: 'array',
                            items: new OA\Items(type: 'string'),
                        ),
                        example: ['title' => ['The title field must not be greater than 255 characters.']],
                    ),
                ],
                type: 'object',
            )),
            new OA\Response(response: 500, description: 'Unhandled server/Google error (body is not a client contract; show your own error text)', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Server error'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Google API request failed.'),
                ],
            )),
        ],
    )]
    public function create(): void {}

    #[OA\Post(
        path: '/api/google/docs/generate',
        operationId: 'docs.generate',
        tags: ['Docs (NOT LIVE)'],
        summary: 'Create a document from a template (legacy)',
        description: 'DO NOT BUILD / NOT LIVE — deprecated reference only. Current Google consent grants only openid/email/profile, drive.file and gmail.send; this will fail until a backend delta announces new scopes/handlers. LEGACY WARNING: this pair (generate, generate-and-email) depends on a server-configured template document and fixed placeholder fields (name/service/sign); it is not a general template API. Do not build new flows on it. Raw response, no envelope.',
        deprecated: true,
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['name', 'service', 'sign'],
            properties: [
                new OA\Property(property: 'name', type: 'string', example: 'Ahmed Ali'),
                new OA\Property(property: 'service', type: 'string', example: 'Web Development'),
                new OA\Property(property: 'sign', type: 'string', example: 'Ahmed Ali'),
                new OA\Property(property: 'title', type: 'string', nullable: true, example: 'Service Agreement'),
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true, minimum: 1, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', example: 12),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Document created from template (NOT LIVE — do not build).', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'id', type: 'string', nullable: true, example: '1aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789abcdE'),
                    new OA\Property(property: 'title', type: 'string', nullable: true, example: 'Project Proposal'),
                    new OA\Property(property: 'url', type: 'string', nullable: true, example: 'https://docs.google.com/document/d/1aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789abcdE/edit'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found or not owned by the current user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Connection not found')],
            )),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(
                        property: 'errors',
                        type: 'object',
                        additionalProperties: new OA\AdditionalProperties(
                            type: 'array',
                            items: new OA\Items(type: 'string'),
                        ),
                        example: ['name' => ['The name field is required.']],
                    ),
                ],
                type: 'object',
            )),
            new OA\Response(response: 500, description: 'Unhandled server/Google error (body is not a client contract; show your own error text)', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Server error'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Google API request failed.'),
                ],
            )),
        ],
    )]
    public function generate(): void {}

    #[OA\Post(
        path: '/api/google/docs/generate-and-email',
        operationId: 'docs.generateAndEmail',
        tags: ['Docs (NOT LIVE)'],
        summary: 'Generate a PDF from a template and email it via Gmail (legacy)',
        description: 'DO NOT BUILD / NOT LIVE — deprecated reference only. Current Google consent grants only openid/email/profile, drive.file and gmail.send; this will fail until a backend delta announces new scopes/handlers. LEGACY WARNING: depends on a server-configured template document; data keys replace {{key}} placeholders in that template. Not a general document API — do not build new flows on it. Raw response, no envelope.',
        deprecated: true,
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['to', 'subject', 'data'],
            properties: [
                new OA\Property(property: 'to', type: 'array', items: new OA\Items(type: 'string', format: 'email'), example: ['client@example.com']),
                new OA\Property(property: 'subject', type: 'string', example: 'Your document is ready'),
                new OA\Property(property: 'body', type: 'string', nullable: true, example: 'Please find your document attached.'),
                new OA\Property(property: 'data', type: 'object', additionalProperties: true, description: 'Placeholder values for the server template.', example: ['name' => 'Ahmed Ali', 'service' => 'Web Development', 'sign' => 'Ahmed Ali']),
                new OA\Property(property: 'filename', type: 'string', nullable: true, maxLength: 255, example: 'service-agreement.pdf'),
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true, minimum: 1, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', example: 12),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'PDF generated and emailed (NOT LIVE — do not build).', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'PDF generated and emailed successfully.'),
                    new OA\Property(property: 'sent_to', type: 'array', items: new OA\Items(type: 'string', format: 'email'), example: ['client@example.com']),
                    new OA\Property(property: 'doc_id', type: 'string', nullable: true, example: '1aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789abcdE'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found or not owned by the current user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Connection not found')],
            )),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(
                        property: 'errors',
                        type: 'object',
                        additionalProperties: new OA\AdditionalProperties(
                            type: 'array',
                            items: new OA\Items(type: 'string'),
                        ),
                        example: ['to' => ['The to field is required.']],
                    ),
                ],
                type: 'object',
            )),
            new OA\Response(response: 500, description: 'Docs or Gmail error', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Server error'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Google API request failed.'),
                ],
            )),
        ],
    )]
    public function generateAndEmail(): void {}

    #[OA\Get(
        path: '/api/google/docs/{documentId}/pdf',
        operationId: 'docs.downloadPdf',
        tags: ['Docs (NOT LIVE)'],
        summary: 'Export a Google Doc as PDF',
        description: 'DO NOT BUILD / NOT LIVE — deprecated reference only. Current Google consent grants only openid/email/profile, drive.file and gmail.send; this will fail until a backend delta announces new scopes/handlers. Returns the PDF binary inline (Content-Disposition: inline; filename=document.pdf), not JSON.',
        deprecated: true,
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'documentId', in: 'path', required: true, schema: new OA\Schema(type: 'string', example: '1aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789abcdE')),
            new OA\Parameter(name: 'connection_id', in: 'query', required: false, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 12)),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'PDF binary', content: new OA\MediaType(
                mediaType: 'application/pdf',
                schema: new OA\Schema(type: 'string', format: 'binary'),
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found or not owned by the current user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Connection not found')],
            )),
            new OA\Response(response: 500, description: 'Unhandled server/Google error (body is not a client contract; show your own error text)', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Server error'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Google API request failed.'),
                ],
            )),
        ],
    )]
    public function downloadPdf(): void {}

    #[OA\Get(
        path: '/api/google/docs/{documentId}',
        operationId: 'docs.show',
        tags: ['Docs (NOT LIVE)'],
        summary: 'Get a Google Doc',
        description: 'DO NOT BUILD / NOT LIVE — deprecated reference only. Current Google consent grants only openid/email/profile, drive.file and gmail.send; this will fail until a backend delta announces new scopes/handlers. Raw response, no envelope; body is the extracted plain text.',
        deprecated: true,
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'documentId', in: 'path', required: true, schema: new OA\Schema(type: 'string', example: '1aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789abcdE')),
            new OA\Parameter(name: 'connection_id', in: 'query', required: false, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 12)),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Google Doc returned (NOT LIVE — do not build).', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'id', type: 'string', nullable: true, example: '1aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789abcdE'),
                    new OA\Property(property: 'title', type: 'string', nullable: true, example: 'Project Proposal'),
                    new OA\Property(property: 'body', type: 'string', description: 'Extracted plain text of the document.', example: 'This document outlines the project goals, scope, and timeline.'),
                    new OA\Property(property: 'owners', type: 'array', items: new OA\Items(properties: [
                        new OA\Property(property: 'email', type: 'string', nullable: true, example: 'owner@example.com'),
                        new OA\Property(property: 'name', type: 'string', nullable: true, example: 'Ahmed Ali'),
                    ], type: 'object'), example: [['email' => 'owner@example.com', 'name' => 'Ahmed Ali']]),
                    new OA\Property(property: 'lastModified', type: 'string', nullable: true, example: '2026-12-10T14:30:00Z'),
                    new OA\Property(property: 'url', type: 'string', nullable: true, example: 'https://docs.google.com/document/d/1aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789abcdE/edit'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found or not owned by the current user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Connection not found')],
            )),
            new OA\Response(response: 500, description: 'Unhandled server/Google error (body is not a client contract; show your own error text)', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Server error'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Google API request failed.'),
                ],
            )),
        ],
    )]
    public function show(): void {}

    #[OA\Post(
        path: '/api/google/docs/{documentId}',
        operationId: 'docs.appendText',
        tags: ['Docs (NOT LIVE)'],
        summary: 'Append text to a Google Doc',
        description: 'DO NOT BUILD / NOT LIVE — deprecated reference only. Current Google consent grants only openid/email/profile, drive.file and gmail.send; this will fail until a backend delta announces new scopes/handlers. Raw response, no envelope.',
        deprecated: true,
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'documentId', in: 'path', required: true, schema: new OA\Schema(type: 'string', example: '1aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789abcdE')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['text'],
            properties: [
                new OA\Property(property: 'text', type: 'string', example: 'Meeting notes: the launch is scheduled for December 20, 2026.'),
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true, minimum: 1, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', example: 12),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Text appended to the Google Doc (NOT LIVE — do not build).', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Text appended successfully.'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found or not owned by the current user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Connection not found')],
            )),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(
                        property: 'errors',
                        type: 'object',
                        additionalProperties: new OA\AdditionalProperties(
                            type: 'array',
                            items: new OA\Items(type: 'string'),
                        ),
                        example: ['text' => ['The text field is required.']],
                    ),
                ],
                type: 'object',
            )),
            new OA\Response(response: 500, description: 'Unhandled server/Google error (body is not a client contract; show your own error text)', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Server error'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Google API request failed.'),
                ],
            )),
        ],
    )]
    public function appendText(): void {}

    #[OA\Put(
        path: '/api/google/docs/{documentId}',
        operationId: 'docs.update',
        tags: ['Docs (NOT LIVE)'],
        summary: 'Replace the content of a Google Doc',
        description: 'DO NOT BUILD / NOT LIVE — deprecated reference only. Current Google consent grants only openid/email/profile, drive.file and gmail.send; this will fail until a backend delta announces new scopes/handlers. Response: {message, data: {message}}.',
        deprecated: true,
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'documentId', in: 'path', required: true, schema: new OA\Schema(type: 'string', example: '1aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789abcdE')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['content'],
            properties: [
                new OA\Property(property: 'content', type: 'string', example: 'Updated project proposal content.'),
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true, minimum: 1, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', example: 12),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Google Doc content replaced (NOT LIVE — do not build).', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Document updated successfully.'),
                    new OA\Property(property: 'data', type: 'object', properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Document updated successfully.'),
                    ], example: ['message' => 'Document updated successfully.']),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found or not owned by the current user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Connection not found')],
            )),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(
                        property: 'errors',
                        type: 'object',
                        additionalProperties: new OA\AdditionalProperties(
                            type: 'array',
                            items: new OA\Items(type: 'string'),
                        ),
                        example: ['content' => ['The content field is required.']],
                    ),
                ],
                type: 'object',
            )),
            new OA\Response(response: 500, description: 'Unhandled server/Google error (body is not a client contract; show your own error text)', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Server error'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Google API request failed.'),
                ],
            )),
        ],
    )]
    public function update(): void {}

    #[OA\Delete(
        path: '/api/google/docs/{documentId}',
        operationId: 'docs.delete',
        tags: ['Docs (NOT LIVE)'],
        summary: 'Move a Google Doc to trash',
        description: 'DO NOT BUILD / NOT LIVE — deprecated reference only. Current Google consent grants only openid/email/profile, drive.file and gmail.send; this will fail until a backend delta announces new scopes/handlers. Response: {message, data: {message}}. Trashes the file; does not permanently delete it.',
        deprecated: true,
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'documentId', in: 'path', required: true, schema: new OA\Schema(type: 'string', example: '1aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789abcdE')),
            new OA\Parameter(name: 'connection_id', in: 'query', required: false, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 12)),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Google Doc moved to trash (NOT LIVE — do not build).', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Document deleted successfully.'),
                    new OA\Property(property: 'data', type: 'object', properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Document deleted successfully.'),
                    ], example: ['message' => 'Document deleted successfully.']),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found or not owned by the current user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Connection not found')],
            )),
            new OA\Response(response: 500, description: 'Unhandled server/Google error (body is not a client contract; show your own error text)', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Server error'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Google API request failed.'),
                ],
            )),
        ],
    )]
    public function delete(): void {}
}
