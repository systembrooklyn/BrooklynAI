<?php

namespace App\Modules\Swagger;

use OpenApi\Attributes as OA;

#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Sanctum',
    description: 'Laravel Sanctum personal access token. Send as `Authorization: Bearer <token>`.',
)]
class BearerAuthSecurityScheme {}
