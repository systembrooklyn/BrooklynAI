<?php

namespace App\Modules\Automation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Automation\Application\Actions\ValidateWorkflowAction;
use App\Modules\Automation\Core\Exceptions\WorkflowNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /api/workflows/{id}/validate — validates the workflow's saved
 * configuration without persisting anything and without activating it.
 *
 * Always returns 200 (except 404 for a missing/not-owned workflow);
 * validity is in the body so the editor can display every error at
 * once: {valid: bool, errors: [{location, code, message}]}.
 * Locations are 'trigger' or 'step:<position>' (1-based).
 */
class WorkflowValidateController extends Controller
{
    public function __invoke(
        Request $request,
        int $id,
        ValidateWorkflowAction $action,
    ): JsonResponse {
        try {
            $data = $action->execute((int) $request->user()->id, $id);
        } catch (WorkflowNotFoundException) {
            return response()->json([
                'message' => __('automation::messages.not_found'),
            ], 404);
        }

        return response()->json(['data' => $data]);
    }
}
