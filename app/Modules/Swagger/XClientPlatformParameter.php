<?php

namespace App\Modules\Swagger;

use OpenApi\Attributes as OA;

#[OA\Parameter(
    parameter: 'XClientPlatform',
    name: 'X-Client-Platform',
    in: 'header',
    required: false,
    description: 'Client platform initiating the request. Determines OAuth redirect routing. Supported: `web`, `mobile`, `spa` (the /app test console; connection and Picker flows return to the console). Default: `web`.',
    schema: new OA\Schema(type: 'string', enum: ['web', 'mobile', 'spa'], default: 'web'),
)]
class XClientPlatformParameter {}
