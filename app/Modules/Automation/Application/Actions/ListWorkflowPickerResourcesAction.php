<?php

namespace App\Modules\Automation\Application\Actions;

use App\Modules\Automation\Application\Services\PickerResourceMapping;
use App\Modules\Automation\Application\Services\PickerResourceMetadataCache;
use App\Modules\Automation\Core\Entities\WorkflowStep;
use App\Modules\Automation\Core\Entities\WorkflowTrigger;
use App\Modules\Automation\Core\Exceptions\WorkflowNotFoundException;
use App\Modules\Automation\Core\Exceptions\WorkflowNotOwnedException;
use App\Modules\Automation\Core\Repositories\WorkflowRepository;
use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Integrations\Core\ValueObjects\PickerResourceType;
use App\Modules\Integrations\Infrastructure\Google\Drive\GoogleDriveClient;
use Throwable;

/**
 * Lists, for every trigger and action step of a workflow, the Google
 * resource persisted in its config — enriched with the resource's
 * current name/MIME type/link from Drive where the user's connection
 * can resolve it.
 *
 * This is what the workflow editor displays. It needs no live Picker
 * ticket: the IDs in config are the stable references; the Drive
 * lookup is display-only enrichment.
 *
 * A resource that cannot be resolved (deleted, access lost, no
 * connection) is still listed with its stored id and an
 * `error: resource_unavailable` field — one bad resource never fails
 * the whole response.
 *
 * @return array{workflow_id: int, trigger: array|null, steps: array<int, array>}
 */
final class ListWorkflowPickerResourcesAction
{
    public function __construct(
        private readonly WorkflowRepository $workflows,
        private readonly GoogleCredentialsResolver $credentials,
        private readonly GoogleDriveClient $drive,
        private readonly PickerResourceMapping $mapping,
        private readonly PickerResourceMetadataCache $metadataCache,
    ) {}

    /**
     * @return array{workflow_id: int, trigger: array|null, steps: array<int, array>}
     */
    public function execute(int $userId, int $workflowId): array
    {
        $workflow = $this->workflows->findById($workflowId);

        if ($workflow === null) {
            throw WorkflowNotFoundException::forUser($userId, $workflowId);
        }

        if ($workflow->userId !== $userId) {
            throw WorkflowNotOwnedException::forUser($userId, $workflowId);
        }

        $trigger = $this->workflows->findTriggerForWorkflow($workflowId);

        return [
            'workflow_id' => $workflowId,
            'trigger' => $trigger === null ? null : $this->describeTrigger($userId, $trigger),
            'steps' => array_map(
                fn (WorkflowStep $step) => $this->describeStep($userId, $step),
                $this->workflows->listStepsForWorkflow($workflowId),
            ),
        ];
    }

    /**
     * @return array{node_type: string, node_id: int|null, integration_key: string, trigger_key: string, config_key: string|null, resource: array|null}
     */
    private function describeTrigger(int $userId, WorkflowTrigger $trigger): array
    {
        $mapping = $this->mapping->forTrigger($trigger);

        return [
            'node_type' => 'trigger',
            'node_id' => $trigger->id,
            'integration_key' => $trigger->integrationKey,
            'trigger_key' => $trigger->triggerKey,
            'config_key' => $mapping['config_key'] ?? null,
            'resource' => $mapping === null
                ? null
                : $this->resolveResource($userId, $trigger->connectionId, $trigger->config[$mapping['config_key']] ?? null, $mapping['resource_type']),
        ];
    }

    /**
     * @return array{node_type: string, node_id: int, integration_key: string, action_key: string, config_key: string|null, resource: array|null}
     */
    private function describeStep(int $userId, WorkflowStep $step): array
    {
        $mapping = $this->mapping->forStep($step);

        return [
            'node_type' => 'action',
            // Steps are addressed by position, not row id.
            'node_id' => $step->position,
            'integration_key' => $step->integrationKey,
            'action_key' => $step->actionKey,
            'config_key' => $mapping['config_key'] ?? null,
            'resource' => $mapping === null
                ? null
                : $this->resolveResource($userId, $step->connectionId, $step->config[$mapping['config_key']] ?? null, $mapping['resource_type']),
        ];
    }

    /**
     * @return array{id: string, name: ?string, mime_type: ?string, web_view_link: ?string, resource_type: string, error?: string}|null
     */
    private function resolveResource(int $userId, ?int $connectionId, mixed $storedId, string $expectedType): ?array
    {
        if (! is_string($storedId) || $storedId === '') {
            return null;
        }

        // Display metadata is cached per user + connection + file for
        // 5 minutes (see PickerResourceMetadataCache for the security
        // rules). Ownership was already verified in execute(), and
        // execution paths never read this cache.
        $cached = $this->metadataCache->get($userId, $connectionId, $storedId);
        if ($cached !== null) {
            return $cached;
        }

        try {
            $creds = $this->credentials->resolve($userId, $connectionId);
            $file = $this->drive->getFile($creds, $storedId, ['id', 'name', 'mimeType', 'webViewLink']);

            if (empty($file['id'])) {
                throw new \RuntimeException('Malformed Drive response: missing id.');
            }

            $mimeType = isset($file['mime_type']) ? (string) $file['mime_type'] : null;

            $metadata = [
                'id' => (string) $file['id'],
                'name' => isset($file['name']) ? (string) $file['name'] : null,
                'mime_type' => $mimeType,
                'web_view_link' => isset($file['web_view_link']) ? (string) $file['web_view_link'] : null,
                'resource_type' => PickerResourceType::fromMime($mimeType),
            ];

            $this->metadataCache->put($userId, $connectionId, $storedId, $metadata);

            return $metadata;
        } catch (Throwable) {
            return [
                'id' => $storedId,
                'name' => null,
                'mime_type' => null,
                'web_view_link' => null,
                'resource_type' => $expectedType,
                'error' => 'resource_unavailable',
            ];
        }
    }
}
