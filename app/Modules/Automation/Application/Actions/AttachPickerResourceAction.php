<?php

namespace App\Modules\Automation\Application\Actions;

use App\Modules\Automation\Application\DTOs\AttachPickerResourceInput;
use App\Modules\Automation\Application\DTOs\AttachPickerResourceResult;
use App\Modules\Automation\Application\Services\PickerResourceMapping;
use App\Modules\Automation\Application\Services\PickerResourceMetadataCache;
use App\Modules\Automation\Core\Entities\WorkflowStep;
use App\Modules\Automation\Core\Entities\WorkflowTrigger;
use App\Modules\Automation\Core\Exceptions\PickerAttachException;
use App\Modules\Automation\Core\Exceptions\TriggerNotFoundException;
use App\Modules\Automation\Core\Exceptions\WorkflowNotFoundException;
use App\Modules\Automation\Core\Exceptions\WorkflowNotOwnedException;
use App\Modules\Automation\Core\Exceptions\WorkflowStepNotFoundException;
use App\Modules\Automation\Core\Repositories\WorkflowRepository;
use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Integrations\Application\Actions\RedeemPickerTicketAction;
use App\Modules\Integrations\Core\Exceptions\PickerException;
use App\Modules\Integrations\Core\Repositories\PickerTicketRepository;
use App\Modules\Integrations\Core\ValueObjects\PickerResourceType;
use App\Modules\Integrations\Infrastructure\Google\Drive\GoogleDriveClient;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Attaches a Picker-selected Google resource to a workflow trigger or
 * action step, persisting the stable Google resource ID in the node's
 * existing config (config is a JSON/array column — no new storage, no
 * second resource-management system).
 *
 * Module direction: this lives in Automation because it writes workflow
 * config through WorkflowRepository. It depends on Integrations only
 * through its Core contracts and the redeem action — the same
 * Automation → Integrations direction the upsert actions already use
 * (IntegrationCatalog). Nothing here depends back the other way.
 *
 * Ordering (deliberate):
 *   1. Ownership + node lookup + resource-type check + Drive
 *      re-validation all happen BEFORE the ticket is consumed, so a
 *      rejected attach does not burn the user's one-time ticket.
 *      A ticket alone proves selection, never backend authorization:
 *      the file is re-verified here through the user's own Google
 *      connection (GoogleDriveClient::getFile), exactly as
 *      PickerApiController::complete() does.
 *   2. The ticket redeem (exactly once, CAS-guarded) and the config
 *      write run inside one DB transaction, so a lost race redeems
 *      nothing and writes nothing.
 *
 * Only the mapped config key is changed; every other config entry and
 * every other node field is preserved — including the trigger's
 * runtimeState/pollCursor, which UpsertWorkflowTriggerAction drops.
 */
final class AttachPickerResourceAction
{
    public function __construct(
        private readonly WorkflowRepository $workflows,
        private readonly PickerTicketRepository $tickets,
        private readonly RedeemPickerTicketAction $redeem,
        private readonly GoogleCredentialsResolver $credentials,
        private readonly GoogleDriveClient $drive,
        private readonly PickerResourceMapping $mapping,
        private readonly PickerResourceMetadataCache $metadataCache,
    ) {}

    public function execute(AttachPickerResourceInput $input): AttachPickerResourceResult
    {
        $workflow = $this->workflows->findById($input->workflowId);

        if ($workflow === null) {
            throw WorkflowNotFoundException::forUser($input->userId, $input->workflowId);
        }

        if ($workflow->userId !== $input->userId) {
            throw WorkflowNotOwnedException::forUser($input->userId, $input->workflowId);
        }

        [$node, $configKey, $expectedType] = $this->resolveNode($input);

        // Peek (read-only) — same error mapping as the redeem action,
        // but without consuming the ticket.
        $ticket = $this->tickets->findByTicketHash(hash('sha256', $input->rawTicket));

        if ($ticket === null) {
            throw PickerException::ticketNotFound();
        }

        if ($ticket->userId !== $input->userId) {
            throw PickerException::ticketNotOwned();
        }

        if ($ticket->isConsumed()) {
            throw PickerException::ticketConsumed();
        }

        if ($ticket->isExpired(new DateTimeImmutable)) {
            throw PickerException::ticketExpired();
        }

        if (! PickerResourceType::matches($expectedType, $ticket->mimeType)) {
            throw PickerAttachException::wrongResourceType($expectedType, $ticket->mimeType);
        }

        // Re-validate through the user's authenticated Google connection.
        try {
            $creds = $this->credentials->resolve($input->userId, $node['connection_id']);
            $file = $this->drive->getFile($creds, $ticket->fileId, ['id', 'name', 'mimeType', 'webViewLink']);

            if (empty($file['id']) || (string) $file['id'] !== $ticket->fileId) {
                throw new \RuntimeException('Malformed Drive response: id mismatch.');
            }
        } catch (Throwable) {
            throw PickerAttachException::fileNotAccessible($ticket->fileId);
        }

        $now = new DateTimeImmutable;

        DB::transaction(function () use ($input, $node, $configKey, $file, $now) {
            // Consumes the ticket exactly once (CAS). A concurrent
            // attach of the same ticket loses here and writes nothing.
            $this->redeem->execute($input->userId, $input->rawTicket, $now);

            return $this->writeConfig($node, $configKey, (string) $file['id'], $now);
        });

        // Prime the display-metadata cache with the metadata this
        // attach just verified live against Drive, so the editor's
        // next picker-resources load does not repeat the lookup.
        $this->metadataCache->put($input->userId, $node['connection_id'], (string) $file['id'], [
            'id' => (string) $file['id'],
            'name' => isset($file['name']) ? (string) $file['name'] : null,
            'mime_type' => isset($file['mime_type']) ? (string) $file['mime_type'] : null,
            'web_view_link' => isset($file['web_view_link']) ? (string) $file['web_view_link'] : null,
            'resource_type' => PickerResourceType::fromMime(isset($file['mime_type']) ? (string) $file['mime_type'] : null),
        ]);

        return new AttachPickerResourceResult(
            workflowId: $input->workflowId,
            nodeType: $input->nodeType,
            nodeId: $input->nodeId,
            configKey: $configKey,
            resource: [
                'id' => (string) $file['id'],
                'name' => isset($file['name']) ? (string) $file['name'] : null,
                'mime_type' => isset($file['mime_type']) ? (string) $file['mime_type'] : null,
                'web_view_link' => isset($file['web_view_link']) ? (string) $file['web_view_link'] : null,
                'resource_type' => $node['expected_type'],
            ],
        );
    }

    /**
     * Loads the node and resolves what it accepts.
     *
     * @return array{0: array{kind: string, trigger?: WorkflowTrigger, step?: WorkflowStep, connection_id: ?int, expected_type: string}, 1: string, 2: string}
     */
    private function resolveNode(AttachPickerResourceInput $input): array
    {
        if ($input->nodeType === 'trigger') {
            $trigger = $this->workflows->findTriggerForWorkflow($input->workflowId);

            if ($trigger === null || $trigger->id !== $input->nodeId) {
                throw TriggerNotFoundException::forWorkflow($input->workflowId);
            }

            $mapping = $this->mapping->forTrigger($trigger);

            if ($mapping === null) {
                throw PickerAttachException::unsupportedResource($trigger->integrationKey, $trigger->triggerKey);
            }

            return [
                [
                    'kind' => 'trigger',
                    'trigger' => $trigger,
                    'connection_id' => $trigger->connectionId,
                    'expected_type' => $mapping['resource_type'],
                ],
                $mapping['config_key'],
                $mapping['resource_type'],
            ];
        }

        $step = null;

        foreach ($this->workflows->listStepsForWorkflow($input->workflowId) as $candidate) {
            if ($candidate->position === $input->nodeId) {
                $step = $candidate;
                break;
            }
        }

        if ($step === null) {
            throw WorkflowStepNotFoundException::forPosition($input->workflowId, $input->nodeId);
        }

        $mapping = $this->mapping->forStep($step);

        if ($mapping === null) {
            throw PickerAttachException::unsupportedResource($step->integrationKey, $step->actionKey);
        }

        return [
            [
                'kind' => 'step',
                'step' => $step,
                'connection_id' => $step->connectionId,
                'expected_type' => $mapping['resource_type'],
            ],
            $mapping['config_key'],
            $mapping['resource_type'],
        ];
    }

    /**
     * @param array{kind: string, trigger?: WorkflowTrigger, step?: WorkflowStep} $node
     */
    private function writeConfig(array $node, string $configKey, string $resourceId, DateTimeImmutable $now): void
    {
        if ($node['kind'] === 'trigger') {
            /** @var WorkflowTrigger $trigger */
            $trigger = $node['trigger'];

            $updated = new WorkflowTrigger(
                id: $trigger->id,
                workflowId: $trigger->workflowId,
                integrationKey: $trigger->integrationKey,
                triggerKey: $trigger->triggerKey,
                connectionId: $trigger->connectionId,
                strategy: $trigger->strategy,
                config: array_merge($trigger->config, [$configKey => $resourceId]),
                intervalMinutes: $trigger->intervalMinutes,
                createdAt: $trigger->createdAt,
                updatedAt: $now,
                pollCursor: $trigger->pollCursor,
                nextPollAt: $trigger->nextPollAt,
                runtimeState: $trigger->runtimeState,
            );

            $this->workflows->saveTrigger($updated);

            return;
        }

        /** @var WorkflowStep $step */
        $step = $node['step'];

        $updated = new WorkflowStep(
            id: $step->id,
            workflowId: $step->workflowId,
            position: $step->position,
            integrationKey: $step->integrationKey,
            actionKey: $step->actionKey,
            connectionId: $step->connectionId,
            config: array_merge($step->config, [$configKey => $resourceId]),
            createdAt: $step->createdAt,
            updatedAt: $now,
        );

        $this->workflows->saveStep($updated);
    }
}
