<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

class Gmail
{
    #[OA\Post(
        path: '/api/email/send',
        operationId: 'gmail.send',
        tags: ['Gmail'],
        summary: 'Send an email via Gmail',
        description: 'Direct send endpoint (gmail.send scope only; no inbox reading exists). Always send the explicit connection_id of a gmail-capability connection: omitting it falls back to legacy Google-login tokens, which may be absent or the wrong account. Raw response, no data envelope.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['to', 'subject', 'body'],
            properties: [
                new OA\Property(property: 'to', type: 'string', format: 'email', example: 'amr@example.com'),
                new OA\Property(property: 'cc', type: 'string', nullable: true, description: 'Comma-separated email addresses; each must be a valid email, no line breaks.', example: 'colleague@example.com'),
                new OA\Property(property: 'bcc', type: 'string', nullable: true, description: 'Comma-separated email addresses; each must be a valid email, no line breaks.', example: null),
                new OA\Property(property: 'subject', type: 'string', maxLength: 255, example: 'Your registration is confirmed'),
                new OA\Property(property: 'body', type: 'string', description: 'Message body; HTML when is_html is true (the default), plain text when false.', example: 'Hello Amr Sallam, thanks for registering.'),
                new OA\Property(property: 'is_html', type: 'boolean', nullable: true, default: true, description: 'Defaults to true when omitted.', example: false),
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true, minimum: 1, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', example: 3),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Email sent.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Email sent successfully!'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found or not owned', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', example: 'Connection not found')],
            )),
            new OA\Response(response: 422, description: 'Validation failed.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')), example: ['to' => ['The to field must be a valid email address.']]),
                ],
                type: 'object',
            )),
            new OA\Response(response: 500, description: 'Gmail send failed (generic body; no exception detail is returned)', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', example: 'Email send failed')],
            )),
        ],
    )]
    public function send(): void {}
}
