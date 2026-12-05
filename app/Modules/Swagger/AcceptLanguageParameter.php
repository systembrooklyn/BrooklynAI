<?php

namespace App\Modules\Swagger;

use OpenApi\Attributes as OA;

#[OA\Parameter(
    parameter: 'AcceptLanguage',
    name: 'Accept-Language',
    in: 'header',
    required: false,
    description: 'Preferred response language. Supported: `en`, `ar`. Default: `en`.',
    schema: new OA\Schema(type: 'string', enum: ['en', 'ar'], default: 'en'),
)]
class AcceptLanguageParameter {}
