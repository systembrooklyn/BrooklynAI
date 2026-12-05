<?php

namespace App\Modules\Automation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Automation\Application\Services\WorkflowVariableDiscovery;
use App\Modules\Automation\Core\Exceptions\WorkflowNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /api/workflows/{id}/variables — template variables the editor
 * can offer for a step's config fields.
 *
 * Query: ?for_step=N (1-based step position; only the trigger and
 * steps before N are listed). Without it, every step is listed.
 *
 * The response mirrors what the template resolver can actually
 * resolve: `trigger.*` paths from the trigger payload, and
 * `steps.N.output.*` paths from earlier steps' outputs. Paths for
 * actions without a verified output shape are deliberately absent —
 * only the `steps.N.output` object itself is listed for them.
 */
class WorkflowVariablesController extends Controller
{
    public function __invoke(
        Request $request,
        int $id,
        WorkflowVariableDiscovery $discovery,
    ): JsonResponse {
        $forStep = $request->query('for_step');

        if ($forStep !== null && (! is_numeric($forStep) || (int) $forStep < 1)) {
            return response()->json([
                'message' => 'for_step must be a positive integer.',
            ], 422);
        }

        try {
            $data = $discovery->discover(
                (int) $request->user()->id,
                $id,
                $forStep !== null ? (int) $forStep : null,
            );
        } catch (WorkflowNotFoundException) {
            return response()->json([
                'message' => __('automation::messages.not_found'),
            ], 404);
        }

        return response()->json(['data' => $data]);
    }
}
