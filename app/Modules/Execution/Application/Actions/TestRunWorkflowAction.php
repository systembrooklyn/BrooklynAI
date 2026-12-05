<?php

namespace App\Modules\Execution\Application\Actions;

use App\Modules\Automation\Core\Contracts\TemplateResolver;
use App\Modules\Automation\Core\Exceptions\TemplateResolutionFailed;
use App\Modules\Automation\Core\Exceptions\TemplateSyntaxException;
use App\Modules\Automation\Core\Exceptions\WorkflowNotFoundException;
use App\Modules\Automation\Core\Repositories\WorkflowRepository;
use App\Modules\Automation\Core\ValueObjects\ExecutionContext;
use App\Modules\Automation\Core\ValueObjects\TemplateRef;
use App\Modules\Execution\Application\DTOs\RunWorkflowInput;
use App\Modules\Execution\Application\DTOs\RunWorkflowResult;
use App\Modules\Execution\Application\DTOs\TestPayload;
use App\Modules\Execution\Application\DTOs\TestRunPreview;
use App\Modules\Execution\Application\Services\TestPayloadResolver;
use App\Modules\Execution\Core\Exceptions\TestRunNotPossibleException;
use Illuminate\Support\Str;

/**
 * Dynamic "Run test": executes any workflow with a payload from the
 * latest real event, generated sample data, or a custom payload.
 *
 * Safety invariants:
 *  - executions are recorded with trigger_source "test" and a
 *    "test:" idempotency key, so they never collide with or
 *    suppress production poll/schedule executions;
 *  - trigger runtime state, poll cursors and snapshots are never
 *    modified (payload providers are read-only);
 *  - draft and paused workflows can be tested (testing is an
 *    explicit user action and activates nothing);
 *  - actions run for real — preview() exists so the user sees the
 *    resolved inputs before anything fires.
 */
final class TestRunWorkflowAction
{
    public function __construct(
        private readonly WorkflowRepository $workflows,
        private readonly TestPayloadResolver $payloads,
        private readonly TemplateResolver $templates,
        private readonly RunWorkflowAction $runWorkflow,
    ) {}

    /**
     * @param  array<string, mixed>|null  $customPayload
     */
    public function preview(int $userId, int $workflowId, string $mode, ?array $customPayload): TestRunPreview
    {
        [$trigger, $steps] = $this->loadTestable($userId, $workflowId);
        $testPayload = $this->payloads->resolve($userId, $workflowId, $trigger, $mode, $customPayload);

        return $this->buildPreview($testPayload, $steps);
    }

    /**
     * @param  array<string, mixed>|null  $customPayload
     * @return array{result: RunWorkflowResult, preview: TestRunPreview}
     */
    public function run(int $userId, int $workflowId, string $mode, ?array $customPayload): array
    {
        [$trigger, $steps] = $this->loadTestable($userId, $workflowId);
        $testPayload = $this->payloads->resolve($userId, $workflowId, $trigger, $mode, $customPayload);
        $preview = $this->buildPreview($testPayload, $steps);

        $result = $this->runWorkflow->execute(new RunWorkflowInput(
            userId: $userId,
            workflowId: $workflowId,
            triggerPayload: $testPayload->payload,
            idempotencyKey: 'test:'.Str::uuid()->toString(),
            triggerSource: 'test',
            allowPaused: true,
        ));

        return ['result' => $result, 'preview' => $preview];
    }

    /**
     * @return array{0: \App\Modules\Automation\Core\Entities\WorkflowTrigger, 1: array<int, \App\Modules\Automation\Core\Entities\WorkflowStep>}
     */
    private function loadTestable(int $userId, int $workflowId): array
    {
        $workflow = $this->workflows->findForUser($userId, $workflowId);

        if ($workflow === null) {
            throw WorkflowNotFoundException::forUser($userId, $workflowId);
        }

        $trigger = $this->workflows->findTriggerForWorkflow($workflowId);

        if ($trigger === null) {
            throw TestRunNotPossibleException::noTrigger();
        }

        $steps = $this->workflows->listStepsForWorkflow($workflowId);

        if ($steps === []) {
            throw TestRunNotPossibleException::noSteps();
        }

        return [$trigger, $steps];
    }

    /**
     * @param  array<int, \App\Modules\Automation\Core\Entities\WorkflowStep>  $steps
     */
    private function buildPreview(TestPayload $testPayload, array $steps): TestRunPreview
    {
        $context = new ExecutionContext(
            triggerPayload: $testPayload->payload,
            stepOutputs: [],
        );

        $previewSteps = [];
        $warnings = [];

        foreach ($steps as $step) {
            $stepWarnings = [];
            $resolved = null;

            try {
                $this->templates->validateSyntax($step->config);
                $resolved = $this->templates->resolve($step->config, $context);

                foreach ($this->emptyTemplateValues($step->config, $context) as $field) {
                    $stepWarnings[] = [
                        'code' => 'empty_value',
                        'field' => $field,
                        'message' => 'This value resolves to empty with the test payload. At run time the step receives an empty string.',
                    ];
                }
            } catch (TemplateSyntaxException $e) {
                $stepWarnings[] = [
                    'code' => 'invalid_template',
                    'field' => null,
                    'message' => $e->getMessage(),
                ];
            } catch (TemplateResolutionFailed $e) {
                $isStepOutput = str_contains($e->getMessage(), 'steps.');
                $stepWarnings[] = [
                    'code' => $isStepOutput ? 'step_output_pending' : 'unresolved_variable',
                    'field' => null,
                    'message' => $isStepOutput
                        ? 'Uses an earlier step output, which only exists while the test runs.'
                        : $e->getMessage(),
                ];
            }

            foreach ($stepWarnings as $warning) {
                $warnings[] = ['step_position' => $step->position] + $warning;
            }

            $previewSteps[] = [
                'position' => $step->position,
                'integration_key' => $step->integrationKey,
                'action_key' => $step->actionKey,
                'resolved_config' => $resolved,
                'warnings' => $stepWarnings,
            ];
        }

        return new TestRunPreview($testPayload, $previewSteps, $warnings);
    }

    /**
     * Config leaf paths containing at least one template whose value
     * resolves to empty (null, false, or ''), including templates
     * embedded in larger text — e.g. a missing phone inside a body.
     *
     * @return array<int, string>
     */
    private function emptyTemplateValues(mixed $original, ExecutionContext $context, string $prefix = ''): array
    {
        $fields = [];

        if (is_string($original) && str_contains($original, '{{')) {
            foreach ($this->scanTemplateBodies($original) as $body) {
                try {
                    $value = $context->lookup(TemplateRef::parse($body));
                } catch (TemplateResolutionFailed | TemplateSyntaxException) {
                    continue;
                }

                if ($value === null || $value === false || $value === '') {
                    $fields[] = $prefix === '' ? '(root)' : $prefix;
                    break;
                }
            }
        }

        if (is_array($original)) {
            foreach ($original as $key => $value) {
                $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;
                $fields = array_merge($fields, $this->emptyTemplateValues($value, $context, $path));
            }
        }

        return array_values(array_unique($fields));
    }

    /**
     * @return array<int, string>
     */
    private function scanTemplateBodies(string $value): array
    {
        $bodies = [];
        $offset = 0;
        $length = strlen($value);

        while ($offset < $length) {
            $start = strpos($value, '{{', $offset);

            if ($start === false) {
                break;
            }

            $end = strpos($value, '}}', $start + 2);

            if ($end === false) {
                break;
            }

            $bodies[] = trim(substr($value, $start + 2, $end - $start - 2));
            $offset = $end + 2;
        }

        return $bodies;
    }
}
