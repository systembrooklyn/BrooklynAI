<?php

namespace App\Modules\Execution\Application\Strategies;

use App\Modules\Automation\Core\Entities\Workflow;
use App\Modules\Automation\Core\Entities\WorkflowTrigger;
use App\Modules\Automation\Core\Exceptions\WorkflowNotFoundException;
use App\Modules\Automation\Core\Repositories\WorkflowRepository;
use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Connections\Core\Exceptions\ConnectionNotFoundException;
use App\Modules\Connections\Core\Exceptions\GoogleCredentialsUnavailableException;
use App\Modules\Execution\Application\Actions\RunWorkflowAction;
use App\Modules\Execution\Application\Contracts\TriggerStrategy;
use App\Modules\Execution\Application\DTOs\RunWorkflowInput;
use App\Modules\Execution\Application\DTOs\StrategyResult;
use App\Modules\Execution\Application\Services\DriveTriggerPayloadBuilder;
use App\Modules\Execution\Core\Exceptions\ExecutionAlreadyRunningException;
use App\Modules\Execution\Core\Exceptions\WorkflowNotExecutableException;
use App\Modules\Execution\Core\Repositories\ExecutionRepository;
use App\Modules\Integrations\Infrastructure\Google\Drive\GoogleDriveClient;
use DateTimeImmutable;
use Illuminate\Support\Facades\Log;

/**
 * Polling triggers for Google Drive (Drive Changes API v3).
 *
 * These are POLLING triggers, not real-time: the scheduler calls
 * process() every intervalMinutes and this strategy pages the Changes
 * feed from the persisted page_token in runtime_state.
 *
 * Trigger keys and their matching rules:
 * - new_or_updated_file_in_folder (legacy): any non-removed file
 *   change whose file is in the configured folder.
 * - file_created: non-removed file change in the folder where the file
 *   is newly created. Created rule: created_time equals modified_time
 *   (a file's first version), OR created_time falls within the last
 *   polling interval (covers a file created and then edited again
 *   before the next tick). The interval is the trigger's
 *   intervalMinutes; the window start is $now minus that interval.
 * - file_updated: non-removed file change in the folder where
 *   modified_time is strictly later than created_time.
 *
 * Removed changes (the Drive Changes API `removed` flag) are ignored
 * by every trigger: the flag does not reliably distinguish permanent
 * deletion from loss of access, so there is deliberately no deletion
 * trigger (removed 2026-11-29, do not re-add under another name).
 *
 * Only drive.file scope is used.
 */
final class GoogleDriveChangePollStrategy implements TriggerStrategy
{
    private const STRATEGY_KEY = 'poll';
    private const INTEGRATION_KEY = 'google.drive';

    private const TRIGGER_NEW_OR_UPDATED = 'new_or_updated_file_in_folder';
    private const TRIGGER_FILE_CREATED = 'file_created';
    private const TRIGGER_FILE_UPDATED = 'file_updated';

    /** @var array<int, string> */
    private const SUPPORTED_TRIGGERS = [
        self::TRIGGER_NEW_OR_UPDATED,
        self::TRIGGER_FILE_CREATED,
        self::TRIGGER_FILE_UPDATED,
    ];

    private const DEFAULT_PAGE_SIZE = 100;
    private const MAX_PAGES_PER_TICK = 10;

    public function __construct(
        private readonly WorkflowRepository $workflows,
        private readonly \App\Modules\Connections\Core\Repositories\ConnectionRepository $connections,
        private readonly ExecutionRepository $executions,
        private readonly GoogleCredentialsResolver $credentialsResolver,
        private readonly GoogleDriveClient $driveClient,
        private readonly DriveTriggerPayloadBuilder $payloadBuilder,
        private readonly RunWorkflowAction $runWorkflow,
    ) {}

    public function strategyKey(): string
    {
        return self::STRATEGY_KEY;
    }

    public function process(
        Workflow $workflow,
        WorkflowTrigger $trigger,
        DateTimeImmutable $now,
    ): StrategyResult {
        if ($workflow->id === null) {
            return StrategyResult::skipped('missing_workflow_id');
        }

        if ($trigger->integrationKey !== self::INTEGRATION_KEY) {
            return StrategyResult::skipped('unsupported_integration');
        }

        if (! in_array($trigger->triggerKey, self::SUPPORTED_TRIGGERS, true)) {
            return StrategyResult::skipped('obsolete_trigger');
        }

        $targetFolderId = $trigger->config['folder_id'] ?? null;

        if (! is_string($targetFolderId) || trim($targetFolderId) === '') {
            throw new \RuntimeException('folder_id is required for this trigger.');
        }

        if ($this->executions->hasInProgressForWorkflow((int) $workflow->id)) {
            return StrategyResult::skipped('execution_in_progress');
        }

        try {
            $credentials = $this->credentialsResolver->resolve($workflow->userId, $trigger->connectionId);
        } catch (ConnectionNotFoundException | GoogleCredentialsUnavailableException) {
            return StrategyResult::skipped('credentials_unavailable');
        }

        $runtimeState = $trigger->runtimeState ?? [];
        $pageToken = $runtimeState['page_token'] ?? null;

        if ($pageToken === null) {
            try {
                $pageToken = $this->driveClient->getStartPageToken($credentials);
            } catch (\Throwable $e) {
                Log::warning('Drive poll: start page token failed', [
                    'workflow_id' => $workflow->id,
                    'error' => $e->getMessage(),
                ]);

                return StrategyResult::skipped('start_page_token_failed');
            }

            $this->persistState($trigger, $now, ['page_token' => $pageToken], null);

            return StrategyResult::skipped('page_token_initialized');
        }

        $pagesProcessed = 0;
        $matched = [];
        $finalNewStartToken = null;
        $initialPageToken = $pageToken;

        while ($pagesProcessed < self::MAX_PAGES_PER_TICK) {
            try {
                $result = $this->driveClient->listChanges($credentials, $pageToken, self::DEFAULT_PAGE_SIZE);
            } catch (\Throwable $e) {
                Log::warning('Drive poll: changes list failed', [
                    'workflow_id' => $workflow->id,
                    'error' => $e->getMessage(),
                ]);

                return StrategyResult::skipped('changes_fetch_failed');
            }

            foreach ($result['changes'] as $change) {
                if ($this->matchesTrigger($change, $targetFolderId, $trigger->triggerKey, $now, $trigger->intervalMinutes ?? 5)) {
                    $matched[] = $change;
                }
            }

            if ($result['new_start_page_token'] !== null) {
                $finalNewStartToken = $result['new_start_page_token'];
            }

            if ($result['next_page_token'] === null) {
                break;
            }

            $pageToken = $result['next_page_token'];
            $pagesProcessed++;
        }

        $executed = 0;
        $alreadyRunning = false;
        foreach ($matched as $change) {
            $idempotencyKey = $this->idempotencyKey(
                (int) $workflow->id,
                $trigger->triggerKey,
                $change,
            );

            if ($this->executions->findByIdempotencyKey((int) $workflow->id, $idempotencyKey) !== null) {
                continue;
            }

            try {
                $this->runWorkflow->execute(new RunWorkflowInput(
                    userId: $workflow->userId,
                    workflowId: (int) $workflow->id,
                    triggerPayload: $this->payloadBuilder->fromChange($change, $trigger->triggerKey),
                    idempotencyKey: $idempotencyKey,
                    triggerSource: 'poll',
                ));
                $executed++;
            } catch (WorkflowNotFoundException | WorkflowNotExecutableException) {
                continue;
            } catch (ExecutionAlreadyRunningException) {
                $alreadyRunning = true;
                break;
            }
        }

        if ($alreadyRunning) {
            // Do not advance past matched changes that could not run;
            // the next tick re-fetches them and idempotency dedups any
            // that already executed.
            $this->persistState($trigger, $now, ['page_token' => $initialPageToken], null);

            return $executed > 0
                ? StrategyResult::executed($executed)
                : StrategyResult::skipped('execution_in_progress');
        }

        if ($finalNewStartToken !== null) {
            $this->persistState($trigger, $now, ['page_token' => $finalNewStartToken], null);
        } else {
            $this->persistState($trigger, $now, ['page_token' => $pageToken], null);
        }

        return $executed > 0
            ? StrategyResult::executed($executed)
            : StrategyResult::skipped('no_new_changes');
    }

    private function matchesTrigger(
        array $change,
        string $targetFolderId,
        string $triggerKey,
        DateTimeImmutable $now,
        int $intervalMinutes,
    ): bool {
        if (($change['change_type'] ?? 'file') !== 'file') {
            return false;
        }

        $removed = (bool) ($change['removed'] ?? false);
        $file = $change['file'] ?? null;

        // Removed changes are ignored by every trigger (see class
        // docblock): `removed` does not reliably mean "deleted".
        if ($removed || ! is_array($file)) {
            return false;
        }

        $parents = $file['parents'] ?? [];
        if (! in_array($targetFolderId, $parents, true)) {
            return false;
        }

        return match ($triggerKey) {
            self::TRIGGER_NEW_OR_UPDATED => true,
            self::TRIGGER_FILE_CREATED => $this->isCreated($file, $now, $intervalMinutes),
            self::TRIGGER_FILE_UPDATED => $this->isUpdated($file),
            default => false,
        };
    }

    /**
     * Created rule (see class docblock): first version
     * (created_time == modified_time) or created within the last
     * polling interval.
     */
    private function isCreated(array $file, DateTimeImmutable $now, int $intervalMinutes): bool
    {
        $created = $this->parseTime($file['created_time'] ?? null);
        $modified = $this->parseTime($file['modified_time'] ?? null);

        if ($created === null || $modified === null) {
            return false;
        }

        if ($created == $modified) {
            return true;
        }

        $windowStart = $now->modify('-'.max(1, $intervalMinutes).' minutes');

        return $created >= $windowStart;
    }

    private function isUpdated(array $file): bool
    {
        $created = $this->parseTime($file['created_time'] ?? null);
        $modified = $this->parseTime($file['modified_time'] ?? null);

        if ($created === null || $modified === null) {
            return false;
        }

        return $modified > $created;
    }

    private function parseTime(mixed $value): ?DateTimeImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Idempotency keys differ per trigger key so the same Drive change
     * can legitimately fire a file_created workflow and a
     * file_updated workflow without either deduplicating the other.
     * The legacy trigger keeps its original key format so previously
     * processed changes are not re-fired after this change.
     */
    private function idempotencyKey(int $workflowId, string $triggerKey, array $change): string
    {
        $fileId = (string) ($change['file_id'] ?? '');
        $removed = (bool) ($change['removed'] ?? false);

        if ($triggerKey === self::TRIGGER_NEW_OR_UPDATED) {
            $suffix = ($removed ? 'r' : 'm').':'.($change['file']['modified_time'] ?? '');

            return 'drive:'.$workflowId.':'.$fileId.':'.$suffix;
        }

        $suffix = $removed ? 'removed' : (string) ($change['file']['modified_time'] ?? '');

        return 'drive:'.$triggerKey.':'.$workflowId.':'.$fileId.':'.$suffix;
    }

    /**
     * @return array<string, mixed>
     */
    private function persistState(WorkflowTrigger $trigger, DateTimeImmutable $now, array $runtimeState, ?DateTimeImmutable $nextPollAt): void
    {
        $interval = $trigger->intervalMinutes ?? 5;

        $updated = new WorkflowTrigger(
            id: $trigger->id,
            workflowId: $trigger->workflowId,
            integrationKey: $trigger->integrationKey,
            triggerKey: $trigger->triggerKey,
            connectionId: $trigger->connectionId,
            strategy: $trigger->strategy,
            config: $trigger->config,
            intervalMinutes: $trigger->intervalMinutes,
            createdAt: $trigger->createdAt,
            updatedAt: new DateTimeImmutable,
            pollCursor: $trigger->pollCursor,
            nextPollAt: $nextPollAt ?? $now->modify('+' . $interval . ' minutes'),
            runtimeState: $runtimeState,
        );

        $this->workflows->saveTrigger($updated);
    }
}
