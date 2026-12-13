<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

class Calendar
{
    #[OA\Post(
        path: '/api/calendar/events',
        operationId: 'calendar.create',
        tags: ['Calendar (NOT LIVE)'],
        summary: 'Create a calendar event',
        description: 'DO NOT BUILD / NOT LIVE — deprecated reference only. Current Google consent grants only openid/email/profile, drive.file and gmail.send; this will fail until a backend delta announces new scopes/handlers. start/end must be Y-m-d H:i:s and end after start. email_notification exists on create only.',
        deprecated: true,
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['title', 'start', 'end'],
            properties: [
                new OA\Property(property: 'title', type: 'string', maxLength: 255, example: 'Team standup'),
                new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Weekly team sync to review priorities.'),
                new OA\Property(property: 'start', type: 'string', example: '2026-09-20 10:00:00', description: 'Date-time in Y-m-d H:i:s format (e.g. 2026-09-20 10:00:00); other formats return 422.'),
                new OA\Property(property: 'end', type: 'string', example: '2026-09-20 11:00:00', description: 'Date-time in Y-m-d H:i:s format (e.g. 2026-09-20 10:00:00); other formats return 422.'),
                new OA\Property(property: 'attendees', type: 'array', nullable: true, items: new OA\Items(type: 'string', format: 'email'), example: ['teammate@example.com']),
                new OA\Property(property: 'email_notification', type: 'object', nullable: true, description: 'Create-only: when send is true, an invitation email is sent via Gmail. Update does not accept this field.', properties: [
                    new OA\Property(property: 'send', type: 'boolean', example: true),
                    new OA\Property(property: 'subject', type: 'string', nullable: true, example: 'Invitation: Team standup'),
                    new OA\Property(property: 'body', type: 'string', nullable: true, example: 'You are invited to the team standup on 2026-09-20 at 10:00.'),
                ], example: ['send' => true, 'subject' => 'Invitation: Team standup', 'body' => 'You are invited to the team standup on 2026-09-20 at 10:00.']),
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true, minimum: 1, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', example: 12),
            ],
        )),
        responses: [
            new OA\Response(response: 201, description: 'Calendar event created (NOT LIVE — do not build).', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Event created successfully'),
                    new OA\Property(property: 'data', type: 'object', properties: [
                        new OA\Property(property: 'id', type: 'string', nullable: true, example: 'a1b2c3d4e5f6g7h8i9j0k1l2m3'),
                        new OA\Property(property: 'summary', type: 'string', example: 'Team standup'),
                        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Weekly team sync to review priorities.'),
                        new OA\Property(property: 'location', type: 'string', nullable: true, example: 'Meeting Room 1'),
                        new OA\Property(property: 'start', type: 'object', nullable: true, properties: [
                            new OA\Property(property: 'dateTime', type: 'string', nullable: true, description: 'Y-m-d H:i:s.', example: '2026-09-20 10:00:00'),
                            new OA\Property(property: 'timeZone', type: 'string', nullable: true, example: 'Africa/Cairo'),
                        ], example: ['dateTime' => '2026-09-20 10:00:00', 'timeZone' => 'Africa/Cairo']),
                        new OA\Property(property: 'end', type: 'object', nullable: true, properties: [
                            new OA\Property(property: 'dateTime', type: 'string', nullable: true, description: 'Y-m-d H:i:s.', example: '2026-09-20 11:00:00'),
                            new OA\Property(property: 'timeZone', type: 'string', nullable: true, example: 'Africa/Cairo'),
                        ], example: ['dateTime' => '2026-09-20 11:00:00', 'timeZone' => 'Africa/Cairo']),
                        new OA\Property(property: 'attendees', type: 'array', items: new OA\Items(properties: [
                            new OA\Property(property: 'email', type: 'string', nullable: true, example: 'teammate@example.com'),
                            new OA\Property(property: 'status', type: 'string', enum: ['accepted', 'rejected', 'maybe', 'pending', 'unknown'], example: 'accepted'),
                        ], type: 'object'), example: [['email' => 'teammate@example.com', 'status' => 'accepted']]),
                        new OA\Property(property: 'htmlLink', type: 'string', nullable: true, example: 'https://www.google.com/calendar/event?eid=a1b2c3d4e5f6g7h8i9j0k1l2m3'),
                        new OA\Property(property: 'status', type: 'string', nullable: true, example: 'confirmed'),
                        new OA\Property(property: 'created', type: 'string', nullable: true, example: '2026-09-18T09:15:00Z'),
                        new OA\Property(property: 'updated', type: 'string', nullable: true, example: '2026-09-19T12:00:00Z'),
                    ], example: ['id' => 'a1b2c3d4e5f6g7h8i9j0k1l2m3', 'summary' => 'Team standup', 'description' => 'Weekly team sync to review priorities.', 'location' => 'Meeting Room 1', 'start' => ['dateTime' => '2026-09-20 10:00:00', 'timeZone' => 'Africa/Cairo'], 'end' => ['dateTime' => '2026-09-20 11:00:00', 'timeZone' => 'Africa/Cairo'], 'attendees' => [['email' => 'teammate@example.com', 'status' => 'accepted']], 'htmlLink' => 'https://www.google.com/calendar/event?eid=a1b2c3d4e5f6g7h8i9j0k1l2m3', 'status' => 'confirmed', 'created' => '2026-09-18T09:15:00Z', 'updated' => '2026-09-19T12:00:00Z']),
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
                        example: ['start' => ['The start field must match the format Y-m-d H:i:s.']],
                    ),
                ],
                type: 'object',
            )),
            new OA\Response(response: 500, description: 'Google Calendar error', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Server error'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Google API request failed.'),
                ],
            )),
        ],
    )]
    public function create(): void {}

    #[OA\Get(
        path: '/api/calendar/events',
        operationId: 'calendar.list',
        tags: ['Calendar (NOT LIVE)'],
        summary: 'List calendar events',
        description: 'DO NOT BUILD / NOT LIVE — deprecated reference only. Current Google consent grants only openid/email/profile, drive.file and gmail.send; this will fail until a backend delta announces new scopes/handlers. Response: {message, data: [event], count}.',
        deprecated: true,
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'connection_id', in: 'query', required: false, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 12)),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Calendar events listed (NOT LIVE — do not build).', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Events retrieved successfully'),
                    new OA\Property(property: 'data', type: 'array', items: new OA\Items(type: 'object', additionalProperties: true), description: 'Events in the same shape as the single-event data object.', example: [['id' => 'a1b2c3d4e5f6g7h8i9j0k1l2m3', 'summary' => 'Team standup', 'description' => 'Weekly team sync to review priorities.', 'location' => 'Meeting Room 1', 'start' => ['dateTime' => '2026-09-20 10:00:00', 'timeZone' => 'Africa/Cairo'], 'end' => ['dateTime' => '2026-09-20 11:00:00', 'timeZone' => 'Africa/Cairo'], 'attendees' => [['email' => 'teammate@example.com', 'status' => 'accepted']], 'htmlLink' => 'https://www.google.com/calendar/event?eid=a1b2c3d4e5f6g7h8i9j0k1l2m3', 'status' => 'confirmed', 'created' => '2026-09-18T09:15:00Z', 'updated' => '2026-09-19T12:00:00Z']]),
                    new OA\Property(property: 'count', type: 'integer', example: 3),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found or not owned by the current user', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Connection not found')],
            )),
            new OA\Response(response: 500, description: 'Google Calendar error', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Server error'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Google API request failed.'),
                ],
            )),
        ],
    )]
    public function list(): void {}

    #[OA\Get(
        path: '/api/calendar/events/{eventId}',
        operationId: 'calendar.show',
        tags: ['Calendar (NOT LIVE)'],
        summary: 'Get a calendar event',
        description: 'DO NOT BUILD / NOT LIVE — deprecated reference only. Current Google consent grants only openid/email/profile, drive.file and gmail.send; this will fail until a backend delta announces new scopes/handlers. 404 covers both connection-not-found and event-not-found (distinguish by message only).',
        deprecated: true,
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'eventId', in: 'path', required: true, schema: new OA\Schema(type: 'string', example: 'a1b2c3d4e5f6g7h8i9j0k1l2m3')),
            new OA\Parameter(name: 'connection_id', in: 'query', required: false, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 12)),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Calendar event returned (NOT LIVE — do not build).', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Event retrieved successfully'),
                    new OA\Property(property: 'data', type: 'object', properties: [
                        new OA\Property(property: 'id', type: 'string', nullable: true, example: 'a1b2c3d4e5f6g7h8i9j0k1l2m3'),
                        new OA\Property(property: 'summary', type: 'string', example: 'Team standup'),
                        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Weekly team sync to review priorities.'),
                        new OA\Property(property: 'location', type: 'string', nullable: true, example: 'Meeting Room 1'),
                        new OA\Property(property: 'start', type: 'object', nullable: true, properties: [
                            new OA\Property(property: 'dateTime', type: 'string', nullable: true, description: 'Y-m-d H:i:s.', example: '2026-09-20 10:00:00'),
                            new OA\Property(property: 'timeZone', type: 'string', nullable: true, example: 'Africa/Cairo'),
                        ], example: ['dateTime' => '2026-09-20 10:00:00', 'timeZone' => 'Africa/Cairo']),
                        new OA\Property(property: 'end', type: 'object', nullable: true, properties: [
                            new OA\Property(property: 'dateTime', type: 'string', nullable: true, description: 'Y-m-d H:i:s.', example: '2026-09-20 11:00:00'),
                            new OA\Property(property: 'timeZone', type: 'string', nullable: true, example: 'Africa/Cairo'),
                        ], example: ['dateTime' => '2026-09-20 11:00:00', 'timeZone' => 'Africa/Cairo']),
                        new OA\Property(property: 'attendees', type: 'array', items: new OA\Items(properties: [
                            new OA\Property(property: 'email', type: 'string', nullable: true, example: 'teammate@example.com'),
                            new OA\Property(property: 'status', type: 'string', enum: ['accepted', 'rejected', 'maybe', 'pending', 'unknown'], example: 'accepted'),
                        ], type: 'object'), example: [['email' => 'teammate@example.com', 'status' => 'accepted']]),
                        new OA\Property(property: 'htmlLink', type: 'string', nullable: true, example: 'https://www.google.com/calendar/event?eid=a1b2c3d4e5f6g7h8i9j0k1l2m3'),
                        new OA\Property(property: 'status', type: 'string', nullable: true, example: 'confirmed'),
                        new OA\Property(property: 'created', type: 'string', nullable: true, example: '2026-09-18T09:15:00Z'),
                        new OA\Property(property: 'updated', type: 'string', nullable: true, example: '2026-09-19T12:00:00Z'),
                    ], example: ['id' => 'a1b2c3d4e5f6g7h8i9j0k1l2m3', 'summary' => 'Team standup', 'description' => 'Weekly team sync to review priorities.', 'location' => 'Meeting Room 1', 'start' => ['dateTime' => '2026-09-20 10:00:00', 'timeZone' => 'Africa/Cairo'], 'end' => ['dateTime' => '2026-09-20 11:00:00', 'timeZone' => 'Africa/Cairo'], 'attendees' => [['email' => 'teammate@example.com', 'status' => 'accepted']], 'htmlLink' => 'https://www.google.com/calendar/event?eid=a1b2c3d4e5f6g7h8i9j0k1l2m3', 'status' => 'confirmed', 'created' => '2026-09-18T09:15:00Z', 'updated' => '2026-09-19T12:00:00Z']),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found/not owned, or event not found', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Event not found'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Google API request failed.'),
                ],
            )),
            new OA\Response(response: 500, description: 'Google Calendar error', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Server error'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Google API request failed.'),
                ],
            )),
        ],
    )]
    public function show(): void {}

    #[OA\Put(
        path: '/api/calendar/events/{eventId}',
        operationId: 'calendar.update',
        tags: ['Calendar (NOT LIVE)'],
        summary: 'Update a calendar event',
        description: 'DO NOT BUILD / NOT LIVE — deprecated reference only. Current Google consent grants only openid/email/profile, drive.file and gmail.send; this will fail until a backend delta announces new scopes/handlers. Full replace of title/description/start/end (Y-m-d H:i:s, end after start). email_notification is NOT accepted on update (create-only) — sending it has no effect. Omitting attendees leaves them unchanged.',
        deprecated: true,
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'eventId', in: 'path', required: true, schema: new OA\Schema(type: 'string', example: 'a1b2c3d4e5f6g7h8i9j0k1l2m3')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['title', 'start', 'end'],
            properties: [
                new OA\Property(property: 'title', type: 'string', maxLength: 255, example: 'Team standup'),
                new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Weekly team sync to review priorities.'),
                new OA\Property(property: 'start', type: 'string', example: '2026-09-20 10:00:00', description: 'Date-time in Y-m-d H:i:s format (e.g. 2026-09-20 10:00:00); other formats return 422.'),
                new OA\Property(property: 'end', type: 'string', example: '2026-09-20 11:00:00', description: 'Date-time in Y-m-d H:i:s format (e.g. 2026-09-20 10:00:00); other formats return 422.'),
                new OA\Property(property: 'attendees', type: 'array', nullable: true, items: new OA\Items(type: 'string', format: 'email'), example: ['teammate@example.com']),
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true, minimum: 1, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', example: 12),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Calendar event updated (NOT LIVE — do not build).', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Event updated successfully'),
                    new OA\Property(property: 'data', type: 'object', properties: [
                        new OA\Property(property: 'id', type: 'string', nullable: true, example: 'a1b2c3d4e5f6g7h8i9j0k1l2m3'),
                        new OA\Property(property: 'summary', type: 'string', example: 'Team standup'),
                        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Weekly team sync to review priorities.'),
                        new OA\Property(property: 'location', type: 'string', nullable: true, example: 'Meeting Room 1'),
                        new OA\Property(property: 'start', type: 'object', nullable: true, properties: [
                            new OA\Property(property: 'dateTime', type: 'string', nullable: true, description: 'Y-m-d H:i:s.', example: '2026-09-20 10:00:00'),
                            new OA\Property(property: 'timeZone', type: 'string', nullable: true, example: 'Africa/Cairo'),
                        ], example: ['dateTime' => '2026-09-20 10:00:00', 'timeZone' => 'Africa/Cairo']),
                        new OA\Property(property: 'end', type: 'object', nullable: true, properties: [
                            new OA\Property(property: 'dateTime', type: 'string', nullable: true, description: 'Y-m-d H:i:s.', example: '2026-09-20 11:00:00'),
                            new OA\Property(property: 'timeZone', type: 'string', nullable: true, example: 'Africa/Cairo'),
                        ], example: ['dateTime' => '2026-09-20 11:00:00', 'timeZone' => 'Africa/Cairo']),
                        new OA\Property(property: 'attendees', type: 'array', items: new OA\Items(properties: [
                            new OA\Property(property: 'email', type: 'string', nullable: true, example: 'teammate@example.com'),
                            new OA\Property(property: 'status', type: 'string', enum: ['accepted', 'rejected', 'maybe', 'pending', 'unknown'], example: 'accepted'),
                        ], type: 'object'), example: [['email' => 'teammate@example.com', 'status' => 'accepted']]),
                        new OA\Property(property: 'htmlLink', type: 'string', nullable: true, example: 'https://www.google.com/calendar/event?eid=a1b2c3d4e5f6g7h8i9j0k1l2m3'),
                        new OA\Property(property: 'status', type: 'string', nullable: true, example: 'confirmed'),
                        new OA\Property(property: 'created', type: 'string', nullable: true, example: '2026-09-18T09:15:00Z'),
                        new OA\Property(property: 'updated', type: 'string', nullable: true, example: '2026-09-19T12:00:00Z'),
                    ], example: ['id' => 'a1b2c3d4e5f6g7h8i9j0k1l2m3', 'summary' => 'Team standup', 'description' => 'Weekly team sync to review priorities.', 'location' => 'Meeting Room 1', 'start' => ['dateTime' => '2026-09-20 10:00:00', 'timeZone' => 'Africa/Cairo'], 'end' => ['dateTime' => '2026-09-20 11:00:00', 'timeZone' => 'Africa/Cairo'], 'attendees' => [['email' => 'teammate@example.com', 'status' => 'accepted']], 'htmlLink' => 'https://www.google.com/calendar/event?eid=a1b2c3d4e5f6g7h8i9j0k1l2m3', 'status' => 'confirmed', 'created' => '2026-09-18T09:15:00Z', 'updated' => '2026-09-19T12:00:00Z']),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found/not owned, or event not found', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', nullable: true, example: 'Event not found'),
                    new OA\Property(property: 'error', type: 'string', nullable: true, example: 'Google API request failed.'),
                ],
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
                        example: ['end' => ['The end field must be a date after start.']],
                    ),
                ],
                type: 'object',
            )),
            new OA\Response(response: 500, description: 'Google Calendar error', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Server error'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Google API request failed.'),
                ],
            )),
        ],
    )]
    public function update(): void {}

    #[OA\Delete(
        path: '/api/calendar/events/{eventId}',
        operationId: 'calendar.delete',
        tags: ['Calendar (NOT LIVE)'],
        summary: 'Delete a calendar event',
        description: 'DO NOT BUILD / NOT LIVE — deprecated reference only. Current Google consent grants only openid/email/profile, drive.file and gmail.send; this will fail until a backend delta announces new scopes/handlers. Message-only response.',
        deprecated: true,
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'eventId', in: 'path', required: true, schema: new OA\Schema(type: 'string', example: 'a1b2c3d4e5f6g7h8i9j0k1l2m3')),
            new OA\Parameter(name: 'connection_id', in: 'query', required: false, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 12)),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Calendar event deleted (NOT LIVE — do not build).', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Event deleted successfully'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Connection not found/not owned, or event not found', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Event not found'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Google API request failed.'),
                ],
            )),
            new OA\Response(response: 500, description: 'Google Calendar error', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Server error'),
                    new OA\Property(property: 'error', type: 'string', description: 'Upstream Google error detail; display your own text, never this raw value.', example: 'Google API request failed.'),
                ],
            )),
        ],
    )]
    public function delete(): void {}
}
