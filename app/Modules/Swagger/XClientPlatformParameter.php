<?php

namespace App\Modules\Swagger;

use OpenApi\Attributes as OA;

#[OA\Parameter(
    parameter: 'XClientPlatform',
    name: 'X-Client-Platform',
    in: 'header',
    required: false,
    description: 'Client platform initiating the request; determines OAuth/Picker redirect routing. Send this header ONLY as `spa` from the /app test console or `mobile` from the mobile app. The production website sends NO X-Client-Platform header at all — a missing header (or any unrecognised value, including `web`) is treated as the website flow. Do NOT send `web` as a default, and never send `mobile` from the website.',
    schema: new OA\Schema(type: 'string', enum: ['web', 'spa', 'mobile']),
)]
class XClientPlatformParameter {}
