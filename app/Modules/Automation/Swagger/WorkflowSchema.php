<?php

namespace App\Modules\Automation\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Workflow',
    description: 'Only GET /api/workflows/{id} populates trigger and steps. The list and every mutation response (create, update, restore, activate, pause) return trigger: null and steps: [] even when the workflow has them — never render an empty canvas from a mutation response; re-fetch the detail.',
    required: ['id', 'name', 'status', 'created_at', 'updated_at', 'trigger', 'steps'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 12),
        new OA\Property(property: 'name', type: 'string', example: 'Form responses to Gmail'),
        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Emails the respondent and logs the response to a sheet.'),
        new OA\Property(property: 'status', type: 'string', enum: ['draft', 'active', 'paused'], example: 'draft'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-12-01T10:15:30.000000Z'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-12-13T09:00:00.000000Z'),
        new OA\Property(property: 'deleted_at', type: 'string', format: 'date-time', nullable: true, description: 'Set only on soft-deleted (trashed) workflows.', example: null),
        new OA\Property(property: 'trigger', ref: '#/components/schemas/WorkflowTrigger', nullable: true, description: 'Populated only by GET /api/workflows/{id}; null in list/mutation responses and when no trigger is saved.'),
        new OA\Property(
            property: 'steps',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/WorkflowStep'),
            description: 'Populated only by GET /api/workflows/{id}; [] in list/mutation responses.',
        ),
    ],
    type: 'object',
)]
class WorkflowSchema {}
