<?php

namespace App\Modules\Automation\Application\Actions;

use App\Modules\Automation\Application\Services\WorkflowCapabilityValidator;
use App\Modules\Automation\Application\Services\WorkflowTriggerActionCompatibilityValidator;
use App\Modules\Automation\Core\Contracts\TemplateResolver;
use App\Modules\Automation\Core\Entities\WorkflowStep;
use App\Modules\Automation\Core\Entities\WorkflowTrigger;
use App\Modules\Automation\Core\Exceptions\TemplateSyntaxException;
use App\Modules\Automation\Core\Exceptions\WorkflowCapabilityException;
use App\Modules\Automation\Core\Exceptions\WorkflowNotFoundException;
use App\Modules\Automation\Core\Repositories\WorkflowRepository;
use App\Modules\Integrations\Application\Services\IntegrationCatalog;
use App\Modules\Integrations\Core\Entities\ActionDefinition;
use App\Modules\Integrations\Core\Entities\TriggerDefinition;
use App\Modules\Integrations\Core\ValueObjects\FieldDefinition;

/**
 * Validates a workflow's saved configuration without persisting
 * anything and without activating it — the pre-execution check the
 * editor runs before offering "Activate".
 *
 * It mirrors the checks ActivateWorkflowAction performs (catalog
 * membership, capability/scope/connection, trigger/action
 * compatibility) and adds the two checks activation does not do:
 * required config fields present, and template syntax valid. Unlike
 * activation, which throws on the first failure, this collects every
 * error so the editor can show them all at once.
 */
final class ValidateWorkflowAction
{
    public function __construct(
        private readonly WorkflowRepository $workflows,
        private readonly IntegrationCatalog $catalog,
        private readonly TemplateResolver $templates,
        private readonly WorkflowCapabilityValidator $capabilities,
        private readonly WorkflowTriggerActionCompatibilityValidator $compatibility,
    ) {}

    /**
     * @return array{valid: bool, errors: array<int, array{location: string, code: string, message: string}>}
     *
     * @throws WorkflowNotFoundException
     */
    public function execute(int $userId, int $workflowId): array
    {
        $workflow = $this->workflows->findForUser($userId, $workflowId);

        if ($workflow === null) {
            throw WorkflowNotFoundException::forUser($userId, $workflowId);
        }

        $errors = [];
        $trigger = $this->workflows->findTriggerForWorkflow($workflowId);

        if ($trigger === null) {
            $errors[] = $this->error('trigger', 'missing_trigger', 'This workflow has no trigger. Add a trigger before activating it.');
        } else {
            $this->validateTrigger($trigger, $userId, $errors);
        }

        foreach ($this->workflows->listStepsForWorkflow($workflowId) as $step) {
            $this->validateStep($step, $userId, $trigger, $errors);
        }

        return ['valid' => $errors === [], 'errors' => $errors];
    }

    /**
     * @param  array<int, array{location: string, code: string, message: string}>  $errors
     */
    private function validateTrigger(WorkflowTrigger $trigger, int $userId, array &$errors): void
    {
        $integration = $this->catalog->find($trigger->integrationKey);

        if ($integration === null) {
            $errors[] = $this->error('trigger', WorkflowCapabilityException::ERROR_UNKNOWN_INTEGRATION, "Unknown integration '{$trigger->integrationKey}'.");

            return;
        }

        $definition = null;

        foreach ($integration->triggers as $candidate) {
            if ($candidate->key === $trigger->triggerKey) {
                $definition = $candidate;
                break;
            }
        }

        if ($definition === null) {
            $errors[] = $this->error('trigger', WorkflowCapabilityException::ERROR_UNKNOWN_TRIGGER, "Unknown trigger '{$trigger->integrationKey}.{$trigger->triggerKey}'.");

            return;
        }

        $this->checkRequiredFields('trigger', $definition->fields, $trigger->config, $errors);
        $this->checkTemplateSyntax('trigger', $trigger->config, $errors);
        $this->checkCapability('trigger', $definition, $trigger->connectionId, $userId, $errors);
    }

    /**
     * @param  array<int, array{location: string, code: string, message: string}>  $errors
     */
    private function validateStep(WorkflowStep $step, int $userId, ?WorkflowTrigger $trigger, array &$errors): void
    {
        $location = 'step:'.$step->position;
        $integration = $this->catalog->find($step->integrationKey);

        if ($integration === null) {
            $errors[] = $this->error($location, WorkflowCapabilityException::ERROR_UNKNOWN_INTEGRATION, "Unknown integration '{$step->integrationKey}'.");

            return;
        }

        $definition = null;

        foreach ($integration->actions as $candidate) {
            if ($candidate->key === $step->actionKey) {
                $definition = $candidate;
                break;
            }
        }

        if ($definition === null) {
            $errors[] = $this->error($location, WorkflowCapabilityException::ERROR_UNKNOWN_ACTION, "Unknown action '{$step->integrationKey}.{$step->actionKey}'.");

            return;
        }

        $this->checkRequiredFields($location, $definition->fields, $step->config, $errors);
        $this->checkTemplateSyntax($location, $step->config, $errors);
        $this->checkCapability($location, $definition, $step->connectionId, $userId, $errors);

        if ($trigger !== null) {
            try {
                $this->compatibility->validate(
                    location: $location,
                    actionIntegrationKey: $step->integrationKey,
                    actionKey: $step->actionKey,
                    triggerIntegrationKey: $trigger->integrationKey,
                    triggerKey: $trigger->triggerKey,
                );
            } catch (WorkflowCapabilityException $e) {
                $errors[] = $this->error($location, $e->errorCode(), 'This action cannot be used with the current trigger.');
            }
        }
    }

    /**
     * @param  array<int, FieldDefinition>  $fields
     * @param  array<int, array{location: string, code: string, message: string}>  $errors
     */
    private function checkRequiredFields(string $location, array $fields, array $config, array &$errors): void
    {
        foreach ($fields as $field) {
            if (! $field->required) {
                continue;
            }

            $value = $config[$field->key] ?? null;

            if ($value === null || (is_string($value) && trim($value) === '')) {
                $errors[] = $this->error(
                    $location,
                    'missing_required_field',
                    "Required field '{$field->key}' ({$field->label}) is missing.",
                );
            }
        }
    }

    /**
     * @param  array<int, array{location: string, code: string, message: string}>  $errors
     */
    private function checkTemplateSyntax(string $location, array $config, array &$errors): void
    {
        try {
            $this->templates->validateSyntax($config);
        } catch (TemplateSyntaxException $e) {
            $errors[] = $this->error($location, 'invalid_template', $e->getMessage());
        }
    }

    /**
     * @param  array<int, array{location: string, code: string, message: string}>  $errors
     */
    private function checkCapability(string $location, TriggerDefinition|ActionDefinition $definition, ?int $connectionId, int $userId, array &$errors): void
    {
        try {
            $this->capabilities->validate(
                location: $location,
                capability: $definition->capability,
                requiredScopes: array_map(static fn ($s) => $s->value, $definition->requiredScopes),
                connectionId: $connectionId,
                userId: $userId,
            );
        } catch (WorkflowCapabilityException $e) {
            $errors[] = $this->error($location, $e->errorCode(), $this->capabilityMessage($e->errorCode()));
        }
    }

    private function capabilityMessage(string $code): string
    {
        return match ($code) {
            WorkflowCapabilityException::ERROR_MISSING_CONNECTION => 'A Google connection is required for this node.',
            WorkflowCapabilityException::ERROR_CONNECTION_NOT_FOUND => 'The selected connection is unavailable or belongs to another user.',
            WorkflowCapabilityException::ERROR_UNSUPPORTED_CAPABILITY => 'This capability is not supported by the backend.',
            WorkflowCapabilityException::ERROR_MISSING_SCOPES => 'The selected connection is missing a required OAuth scope.',
            default => 'Capability validation failed.',
        };
    }

    /**
     * @return array{location: string, code: string, message: string}
     */
    private function error(string $location, string $code, string $message): array
    {
        return ['location' => $location, 'code' => $code, 'message' => $message];
    }
}
