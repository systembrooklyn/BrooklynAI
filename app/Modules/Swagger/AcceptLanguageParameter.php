<?php

namespace App\Modules\Swagger;

use OpenApi\Attributes as OA;

#[OA\Parameter(
    parameter: 'AcceptLanguage',
    name: 'Accept-Language',
    in: 'header',
    required: false,
    description: 'Response language: `en` (default) or `ar`. Render catalog text exactly as received.',
    schema: new OA\Schema(type: 'string', enum: ['en', 'ar'], default: 'en'),
)]
class AcceptLanguageParameter {}
