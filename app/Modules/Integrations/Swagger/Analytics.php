<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

class Analytics
{
    #[OA\Get(
        path: '/api/google/analytics/properties',
        operationId: 'analytics.listProperties',
        tags: ['Analytics (NOT LIVE)'],
        summary: 'List GA4 properties',
        description: 'DO NOT BUILD / NOT LIVE — deprecated reference only. Current Google consent grants only openid/email/profile, drive.file and gmail.send; this will fail until a backend delta announces new scopes/handlers. Response: {message, data: [property]}. Catalog google.analytics must stay hard-hidden in clients despite executable: true.',
        deprecated: true,
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'connection_id', in: 'query', required: false, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 12)),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'GA4 properties listed (NOT LIVE — do not build).', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Properties retrieved successfully.'),
                    new OA\Property(property: 'data', type: 'array', items: new OA\Items(properties: [
                        new OA\Property(property: 'property_id', type: 'string', example: '123456789'),
                        new OA\Property(property: 'name', type: 'string', nullable: true, example: 'BrooklynAi Website'),
                        new OA\Property(property: 'time_zone', type: 'string', example: 'Africa/Cairo'),
                        new OA\Property(property: 'currency_code', type: 'string', example: 'EGP'),
                        new OA\Property(property: 'account_id', type: 'string', example: '987654321'),
                        new OA\Property(property: 'account_name', type: 'string', nullable: true, example: 'BrooklynAi'),
                    ], type: 'object'), example: [['property_id' => '123456789', 'name' => 'BrooklynAi Website', 'time_zone' => 'Africa/Cairo', 'currency_code' => 'EGP', 'account_id' => '987654321', 'account_name' => 'BrooklynAi']]),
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
    public function listProperties(): void {}

    #[OA\Post(
        path: '/api/google/analytics/properties/{propertyId}',
        operationId: 'analytics.report',
        tags: ['Analytics (NOT LIVE)'],
        summary: 'Run a GA4 report',
        description: 'DO NOT BUILD / NOT LIVE — deprecated reference only. Current Google consent grants only openid/email/profile, drive.file and gmail.send; this will fail until a backend delta announces new scopes/handlers. Defaults when omitted: startDate 30daysAgo, endDate today, dimensions date,country,deviceCategory, metrics sessions,totalUsers,activeUsers,bounceRate. dimensions/metrics are comma-separated strings. Dates must be valid dates (endDate on/after startDate) or 422.',
        deprecated: true,
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'propertyId', in: 'path', required: true, description: 'GA4 property id (numeric, without the properties/ prefix).', schema: new OA\Schema(type: 'string', example: '123456789')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'startDate', type: 'string', nullable: true, description: 'Default 30daysAgo.', example: '30daysAgo'),
                new OA\Property(property: 'endDate', type: 'string', nullable: true, description: 'Default today.', example: 'today'),
                new OA\Property(property: 'dimensions', type: 'string', nullable: true, description: 'Comma-separated. Default date,country,deviceCategory.', example: 'date,country,deviceCategory'),
                new OA\Property(property: 'metrics', type: 'string', nullable: true, description: 'Comma-separated. Default sessions,totalUsers,activeUsers,bounceRate.', example: 'sessions,totalUsers,activeUsers,bounceRate'),
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true, minimum: 1, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', example: 12),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'GA4 report returned (NOT LIVE — do not build).', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Report retrieved successfully.'),
                    new OA\Property(property: 'data', type: 'object', properties: [
                        new OA\Property(property: 'dimensionHeaders', type: 'array', items: new OA\Items(type: 'string', nullable: true), example: ['date', 'country', 'deviceCategory']),
                        new OA\Property(property: 'metricHeaders', type: 'array', items: new OA\Items(type: 'string', nullable: true), example: ['sessions', 'totalUsers', 'activeUsers', 'bounceRate']),
                        new OA\Property(property: 'rows', type: 'array', items: new OA\Items(properties: [
                            new OA\Property(property: 'dimensions', type: 'array', items: new OA\Items(type: 'string', nullable: true), example: ['2026-12-13', 'Egypt', 'desktop']),
                            new OA\Property(property: 'metrics', type: 'array', items: new OA\Items(type: 'string', nullable: true), example: ['128', '96', '84', '0.42']),
                        ], type: 'object'), example: [['dimensions' => ['2026-12-13', 'Egypt', 'desktop'], 'metrics' => ['128', '96', '84', '0.42']]]),
                    ], example: ['dimensionHeaders' => ['date', 'country', 'deviceCategory'], 'metricHeaders' => ['sessions', 'totalUsers', 'activeUsers', 'bounceRate'], 'rows' => [['dimensions' => ['2026-12-13', 'Egypt', 'desktop'], 'metrics' => ['128', '96', '84', '0.42']]]]),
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
                        example: ['endDate' => ['The endDate field must be a date after or equal to startDate.']],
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
    public function report(): void {}

    #[OA\Get(
        path: '/api/google/analytics/properties/{propertyId}/realtime',
        operationId: 'analytics.realtime',
        tags: ['Analytics (NOT LIVE)'],
        summary: 'GA4 realtime overview',
        description: 'DO NOT BUILD / NOT LIVE — deprecated reference only. Current Google consent grants only openid/email/profile, drive.file and gmail.send; this will fail until a backend delta announces new scopes/handlers. Fixed metrics activeUsers/eventCount/screenPageViews by country/deviceCategory.',
        deprecated: true,
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'propertyId', in: 'path', required: true, description: 'GA4 property id (numeric, without the properties/ prefix).', schema: new OA\Schema(type: 'string', example: '123456789')),
            new OA\Parameter(name: 'connection_id', in: 'query', required: false, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 12)),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'GA4 realtime overview returned (NOT LIVE — do not build).', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Realtime overview retrieved successfully.'),
                    new OA\Property(property: 'data', type: 'object', properties: [
                        new OA\Property(property: 'dimensionHeaders', type: 'array', items: new OA\Items(type: 'string', nullable: true), example: ['country', 'deviceCategory']),
                        new OA\Property(property: 'metricHeaders', type: 'array', items: new OA\Items(type: 'string', nullable: true), example: ['activeUsers', 'eventCount', 'screenPageViews']),
                        new OA\Property(property: 'rows', type: 'array', items: new OA\Items(properties: [
                            new OA\Property(property: 'dimensions', type: 'array', items: new OA\Items(type: 'string', nullable: true), example: ['Egypt', 'desktop']),
                            new OA\Property(property: 'metrics', type: 'array', items: new OA\Items(type: 'string', nullable: true), example: ['42', '318', '256']),
                        ], type: 'object'), example: [['dimensions' => ['Egypt', 'desktop'], 'metrics' => ['42', '318', '256']]]),
                    ], example: ['dimensionHeaders' => ['country', 'deviceCategory'], 'metricHeaders' => ['activeUsers', 'eventCount', 'screenPageViews'], 'rows' => [['dimensions' => ['Egypt', 'desktop'], 'metrics' => ['42', '318', '256']]]]),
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
    public function realtime(): void {}

    #[OA\Post(
        path: '/api/google/analytics/home-metrics/{propertyId}',
        operationId: 'analytics.homeMetrics',
        tags: ['Analytics (NOT LIVE)'],
        summary: 'GA4 home-screen metrics',
        description: 'DO NOT BUILD / NOT LIVE — deprecated reference only. Current Google consent grants only openid/email/profile, drive.file and gmail.send; this will fail until a backend delta announces new scopes/handlers. Defaults when omitted: startDate today, endDate today.',
        deprecated: true,
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'propertyId', in: 'path', required: true, description: 'GA4 property id (numeric, without the properties/ prefix).', schema: new OA\Schema(type: 'string', example: '123456789')),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'startDate', type: 'string', nullable: true, description: 'Default today.', example: 'today'),
                new OA\Property(property: 'endDate', type: 'string', nullable: true, description: 'Default today.', example: 'today'),
                new OA\Property(property: 'connection_id', type: 'integer', nullable: true, minimum: 1, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', example: 12),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'GA4 home-screen metrics returned (NOT LIVE — do not build).', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Home screen metrics retrieved successfully.'),
                    new OA\Property(property: 'data', type: 'object', properties: [
                        new OA\Property(property: 'lastUpdated', type: 'string', example: '2026-12-13 15:30:00'),
                        new OA\Property(property: 'metrics', type: 'object', properties: [
                            new OA\Property(property: 'activeUsers', type: 'integer', example: 42),
                            new OA\Property(property: 'eventCount', type: 'integer', example: 318),
                            new OA\Property(property: 'screenPageViews', type: 'integer', example: 256),
                            new OA\Property(property: 'newUsers', type: 'integer', example: 17),
                        ], example: ['activeUsers' => 42, 'eventCount' => 318, 'screenPageViews' => 256, 'newUsers' => 17]),
                    ], example: ['lastUpdated' => '2026-12-13 15:30:00', 'metrics' => ['activeUsers' => 42, 'eventCount' => 318, 'screenPageViews' => 256, 'newUsers' => 17]]),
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
                        example: ['startDate' => ['The startDate field must be a valid date.']],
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
    public function homeMetrics(): void {}

    #[OA\Get(
        path: '/api/google/analytics/viewsbypage/{propertyId}',
        operationId: 'analytics.topPagesByViews',
        tags: ['Analytics (NOT LIVE)'],
        summary: 'GA4 top pages by views',
        description: 'DO NOT BUILD / NOT LIVE — deprecated reference only. Current Google consent grants only openid/email/profile, drive.file and gmail.send; this will fail until a backend delta announces new scopes/handlers. Today only, top 10 pages by screenPageViews.',
        deprecated: true,
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'propertyId', in: 'path', required: true, description: 'GA4 property id (numeric, without the properties/ prefix).', schema: new OA\Schema(type: 'string', example: '123456789')),
            new OA\Parameter(name: 'connection_id', in: 'query', required: false, description: 'Always send the explicit connection id. Omitting it does NOT pick a connection: the server falls back to legacy Google-login tokens on the user record, which may be absent or the wrong account. 404 means the connection was not found/not owned.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 12)),
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'GA4 top pages by views returned (NOT LIVE — do not build).', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Views by page title retrieved successfully.'),
                    new OA\Property(property: 'data', type: 'object', properties: [
                        new OA\Property(property: 'lastUpdated', type: 'string', example: '2026-12-13 15:30:00'),
                        new OA\Property(property: 'timeRange', type: 'string', enum: ['today'], example: 'today'),
                        new OA\Property(property: 'pages', type: 'array', items: new OA\Items(properties: [
                            new OA\Property(property: 'pageTitle', type: 'string', nullable: true, example: 'Home'),
                            new OA\Property(property: 'views', type: 'integer', example: 256),
                        ], type: 'object'), example: [['pageTitle' => 'Home', 'views' => 256]]),
                    ], example: ['lastUpdated' => '2026-12-13 15:30:00', 'timeRange' => 'today', 'pages' => [['pageTitle' => 'Home', 'views' => 256]]]),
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
    public function topPagesByViews(): void {}
}
