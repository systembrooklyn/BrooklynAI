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
        description: 'Read-only, code-defined discovery of integrations, triggers, actions, capabilities, and configuration metadata. Uses the same canonical identifiers as the Workflow APIs. Response labels and descriptions are localized based on the Accept-Language header — render them exactly as received, never hardcode them. HIDE RULE: show an integration/trigger/action only when executable is true, and ALWAYS hard-hide google.analytics even though it currently projects executable: true (zero handlers; NOT LIVE). Calendar and Docs project implemented/executable false (NOT LIVE). Drive and Forms exist only here: no direct HTTP endpoints, discovered at runtime from this catalog. Each node config is a map keyed by field key (no item_kind); optional field keys are present only when set; defaults are not applied server-side. Poll triggers run on the first scheduler tick at/after their interval (tick about every 5 minutes), so a new event waits seconds to ~5 minutes — never promise instant execution.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Automation catalog returned.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Catalog retrieved successfully'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/CatalogResponse'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
        ],
    )]
    public function show(): void {}
}
