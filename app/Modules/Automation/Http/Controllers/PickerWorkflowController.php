<?php

namespace App\Modules\Automation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Automation\Application\Actions\AttachPickerResourceAction;
use App\Modules\Automation\Application\Actions\ListWorkflowPickerResourcesAction;
use App\Modules\Automation\Application\DTOs\AttachPickerResourceInput;
use App\Modules\Automation\Core\Exceptions\PickerAttachException;
use App\Modules\Automation\Core\Exceptions\TriggerNotFoundException;
use App\Modules\Automation\Core\Exceptions\WorkflowNotFoundException;
use App\Modules\Automation\Core\Exceptions\WorkflowNotOwnedException;
use App\Modules\Automation\Core\Exceptions\WorkflowStepNotFoundException;
use App\Modules\Automation\Http\Requests\AttachPickerResourceRequest;
use App\Modules\Integrations\Core\Exceptions\PickerException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Connects Picker selection to workflow configuration.
 *
 * POST /api/picker/attach — redeems a Picker ticket exactly once and
 * persists the stable Google resource ID into the trigger/step config
 * (see AttachPickerResourceAction). The ticket itself is temporary
 * and is never stored on the workflow.
 *
 * GET /api/workflows/{id}/picker-resources — what the workflow editor
 * displays: every node's persisted resource, enriched from Drive.
 * Needs no live ticket.
 */
class PickerWorkflowController extends Controller
{
    public function attach(
        AttachPickerResourceRequest $request,
        AttachPickerResourceAction $action,
    ): JsonResponse {
        try {
            $result = $action->execute(new AttachPickerResourceInput(
                userId: (int) $request->user()->id,
                workflowId: (int) $request->input('workflow_id'),
                nodeType: (string) $request->input('node_type'),
                nodeId: (int) $request->input('node_id'),
                rawTicket: (string) $request->input('ticket'),
            ));
        } catch (WorkflowNotOwnedException) {
            return response()->json(['error' => 'workflow_not_owned'], 403);
        } catch (WorkflowNotFoundException) {
            return response()->json(['error' => 'workflow_not_found'], 404);
        } catch (TriggerNotFoundException | WorkflowStepNotFoundException) {
            return response()->json(['error' => 'node_not_found'], 404);
        } catch (PickerAttachException $e) {
            return response()->json(['error' => $e->errorCode()], 422);
        } catch (PickerException $e) {
            $code = $e->errorCode();
            $status = match ($code) {
                'picker_ticket_not_found', 'picker_ticket_not_owned' => 404,
                'picker_ticket_consumed', 'picker_ticket_expired' => 410,
                default => 422,
            };

            return response()->json(['error' => $code], $status);
        }

        return response()->json($result->toArray());
    }

    public function pickerResources(
        Request $request,
        int $id,
        ListWorkflowPickerResourcesAction $action,
    ): JsonResponse {
        try {
            $data = $action->execute((int) $request->user()->id, $id);
        } catch (WorkflowNotOwnedException) {
            return response()->json(['error' => 'workflow_not_owned'], 403);
        } catch (WorkflowNotFoundException) {
            return response()->json(['error' => 'workflow_not_found'], 404);
        }

        return response()->json(array_merge(['status' => 'ok'], $data));
    }
}
