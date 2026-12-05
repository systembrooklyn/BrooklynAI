<?php

namespace App\Modules\Execution\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Automation\Core\Exceptions\WorkflowNotFoundException;
use App\Modules\Connections\Core\Exceptions\ConnectionNotFoundException;
use App\Modules\Connections\Core\Exceptions\GoogleCredentialsUnavailableException;
use App\Modules\Execution\Application\Actions\ListExecutionsAction;
use App\Modules\Execution\Application\Actions\RunWorkflowAction;
use App\Modules\Execution\Application\Actions\TestRunWorkflowAction;
use App\Modules\Execution\Application\DTOs\ListExecutionsInput;
use App\Modules\Execution\Application\DTOs\RunWorkflowInput;
use App\Modules\Execution\Core\Exceptions\ExecutionAlreadyRunningException;
use App\Modules\Execution\Core\Exceptions\TestDataUnavailableException;
use App\Modules\Execution\Core\Exceptions\TestRunNotPossibleException;
use App\Modules\Execution\Core\Exceptions\WorkflowNotExecutableException;
use App\Modules\Execution\Http\Requests\ListExecutionsRequest;
use App\Modules\Execution\Http\Requests\RunWorkflowRequest;
use App\Modules\Execution\Http\Requests\TestRunWorkflowRequest;
use Illuminate\Http\JsonResponse;

class WorkflowExecutionController extends Controller
{
    public function store(
        RunWorkflowRequest $request,
        int $id,
        RunWorkflowAction $action,
    ): JsonResponse {
        $triggerPayload = (array) ($request->input('trigger_payload') ?? []);

        try {
            $result = $action->execute(new RunWorkflowInput(
                userId: (int) $request->user()->id,
                workflowId: $id,
                triggerPayload: $triggerPayload,
                idempotencyKey: $request->input('idempotency_key'),
            ));
        } catch (WorkflowNotFoundException) {
            return response()->json([
                'message' => __('execution::messages.workflow_not_found'),
            ], 404);
        } catch (WorkflowNotExecutableException) {
            return response()->json([
                'message' => __('execution::messages.workflow_not_executable'),
            ], 409);
        } catch (ExecutionAlreadyRunningException) {
            return response()->json([
                'message' => __('execution::messages.execution_already_running'),
            ], 409);
        }

        return response()->json([
            'message' => __('execution::messages.run_success'),
            'data' => $result->execution->toArray(),
        ], $result->replayed ? 200 : 201);
    }


    /**
     * Dynamic test run preview: resolves the payload and every
     * step's inputs without invoking any handler.
     */
    public function testPreview(
        TestRunWorkflowRequest $request,
        int $id,
        TestRunWorkflowAction $action,
    ): JsonResponse {
        try {
            $preview = $action->preview(
                (int) $request->user()->id,
                $id,
                (string) $request->input('mode'),
                $request->input('payload'),
            );
        } catch (WorkflowNotFoundException) {
            return $this->workflowNotFound();
        } catch (TestRunNotPossibleException | TestDataUnavailableException $e) {
            return $this->testError($e);
        } catch (ConnectionNotFoundException | GoogleCredentialsUnavailableException) {
            return $this->credentialsUnavailable();
        }

        return response()->json([
            'message' => 'Test preview ready.',
            'data' => $preview->toArray(),
        ]);
    }

    /**
     * Dynamic test run: executes the workflow with a payload from
     * the latest real event, sample data, or a custom payload.
     * Actions run for real; the execution is recorded with
     * trigger_source "test" and never affects production polling.
     */
    public function testRun(
        TestRunWorkflowRequest $request,
        int $id,
        TestRunWorkflowAction $action,
    ): JsonResponse {
        try {
            ['result' => $result, 'preview' => $preview] = $action->run(
                (int) $request->user()->id,
                $id,
                (string) $request->input('mode'),
                $request->input('payload'),
            );
        } catch (WorkflowNotFoundException) {
            return $this->workflowNotFound();
        } catch (TestRunNotPossibleException | TestDataUnavailableException $e) {
            return $this->testError($e);
        } catch (ConnectionNotFoundException | GoogleCredentialsUnavailableException) {
            return $this->credentialsUnavailable();
        } catch (ExecutionAlreadyRunningException) {
            return response()->json([
                'message' => __('execution::messages.execution_already_running'),
            ], 409);
        }

        return response()->json([
            'message' => __('execution::messages.run_success'),
            'data' => [
                'execution' => $result->execution->toArray(),
                'test' => $preview->toArray(),
            ],
        ], 201);
    }

    private function workflowNotFound(): JsonResponse
    {
        return response()->json([
            'message' => __('execution::messages.workflow_not_found'),
        ], 404);
    }

    private function testError(TestRunNotPossibleException | TestDataUnavailableException $e): JsonResponse
    {
        return response()->json([
            'message' => $e->getMessage(),
            'error' => $e->errorCode(),
            'context' => $e->context(),
        ], 422);
    }

    private function credentialsUnavailable(): JsonResponse
    {
        return response()->json([
            'message' => 'Please connect a valid Google account before testing this workflow.',
            'error' => 'credentials_unavailable',
        ], 403);
    }

    public function index(
        ListExecutionsRequest $request,
        int $id,
        ListExecutionsAction $action,
    ): JsonResponse {
        try {
            $items = $action->execute(new ListExecutionsInput(
                userId: (int) $request->user()->id,
                workflowId: $id,
                limit: (int) ($request->input('limit') ?? 50),
            ));
        } catch (WorkflowNotFoundException) {
            return response()->json([
                'message' => __('execution::messages.workflow_not_found'),
            ], 404);
        }

        return response()->json([
            'message' => __('execution::messages.list_success'),
            'data' => array_map(static fn($d) => $d->toArray(), $items),
        ]);
    }
}
