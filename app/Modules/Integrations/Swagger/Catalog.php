<?php

namespace App\Modules\Integrations\Swagger;

use OpenApi\Attributes as OA;

class Catalog
{
    #[OA\Get(
        path: '/api/catalog',
        operationId: 'catalog.show',
        tags: ['Catalog'],
        summary: 'Retrieve the automation catalog',
        description: 'Read-only, code-defined discovery of integrations, triggers, actions, capabilities, and configuration metadata. Uses the same canonical identifiers as the Workflow APIs. Response labels and descriptions are localized based on the Accept-Language header.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/CatalogResponse'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
        ],
    )]
    public function show(): void {}
}
