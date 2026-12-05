<?php
namespace App\Modules\Execution\Application\Strategies;

use App\Modules\Automation\Core\Entities\Workflow;
use App\Modules\Automation\Core\Entities\WorkflowTrigger;
use App\Modules\Automation\Core\Repositories\WorkflowRepository;
use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Connections\Core\Exceptions\ConnectionNotFoundException;
use App\Modules\Connections\Core\Exceptions\GoogleCredentialsUnavailableException;
use App\Modules\Execution\Application\Actions\RunWorkflowAction;
use App\Modules\Execution\Application\Contracts\TriggerStrategy;
use App\Modules\Execution\Application\DTOs\RunWorkflowInput;
use App\Modules\Execution\Application\DTOs\StrategyResult;
use App\Modules\Execution\Application\Services\SheetsTriggerPayloadBuilder;
use App\Modules\Execution\Core\Exceptions\ExecutionAlreadyRunningException;
use App\Modules\Execution\Core\Repositories\ExecutionRepository;
use App\Modules\Integrations\Infrastructure\Google\Drive\GoogleDriveClient;
use App\Modules\Integrations\Infrastructure\Google\Sheets\GoogleSheetsClient;
use App\Modules\Integrations\Infrastructure\Eloquent\SheetTriggerSnapshotModel;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class GoogleSheetsPollStrategy implements TriggerStrategy
{
    private const STRATEGY_KEY = 'poll';
    private const INTEGRATION_KEY = 'google.sheets';

    public function __construct(
        private readonly WorkflowRepository $workflows,
        private readonly ExecutionRepository $executions,
        private readonly GoogleCredentialsResolver $credentialsResolver,
        private readonly GoogleDriveClient $driveClient,
        private readonly GoogleSheetsClient $sheetsClient,
        private readonly SheetsTriggerPayloadBuilder $payloadBuilder,
        private readonly RunWorkflowAction $runWorkflow,
    ) {}

    public function strategyKey(): string
    {
        return self::STRATEGY_KEY;
    }

    public function process(Workflow $workflow, WorkflowTrigger $trigger, DateTimeImmutable $now): StrategyResult
    {
        if ($trigger->integrationKey !== self::INTEGRATION_KEY) {
            return StrategyResult::skipped('unsupported_integration');
        }

        if (! in_array($trigger->triggerKey, ['spreadsheet_changed', 'new_row_detected', 'row_updated'])) {
            return StrategyResult::skipped('unsupported_trigger');
        }

        $config = $trigger->config;
        $spreadsheetId = $config['spreadsheet_id'] ?? null;
        if (!$spreadsheetId) {
            throw new \RuntimeException('spreadsheet_id is required for this trigger.');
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

        // BASELINE INITIALIZATION
        if ($pageToken === null) {
            try {
                $pageToken = $this->driveClient->getStartPageToken($credentials);
                $this->persistState($trigger, $now, ['page_token' => $pageToken]);
                if ($trigger->triggerKey !== 'spreadsheet_changed') {
                    $this->saveSnapshot($trigger, $credentials, $spreadsheetId);
                }
            } catch (\Throwable $e) {
                Log::error('Sheets poll: baseline failed', ['error' => $e->getMessage()]);
                return StrategyResult::skipped('baseline_failed');
            }
            return StrategyResult::skipped('baseline_initialized');
        }

        // FETCH CHANGES (PAGINATION)
        $matchedChanges = [];
        $nextPageToken = $pageToken;
        do {
            try {
                $changes = $this->driveClient->listChanges($credentials, $nextPageToken);
            } catch (\Throwable $e) {
                Log::warning('Sheets poll: drive changes list failed', ['error' => $e->getMessage()]);
                return StrategyResult::skipped('changes_fetch_failed');
            }

            foreach ($changes['changes'] as $change) {
                if ($change['file_id'] === $spreadsheetId && !$change['removed']) {
                    $matchedChanges[] = $change;
                }
            }

            if ($changes['new_start_page_token']) {
                $this->persistState($trigger, $now, ['page_token' => $changes['new_start_page_token']]);
                $nextPageToken = null;
            } else {
                $nextPageToken = $changes['next_page_token'];
                $this->persistState($trigger, $now, ['page_token' => $nextPageToken]);
            }
        } while ($nextPageToken !== null);

        if (empty($matchedChanges) && $trigger->triggerKey === 'spreadsheet_changed') {
            return StrategyResult::skipped('no_changes_detected');
        }

        // EXECUTION
        $executed = 0;

        if ($trigger->triggerKey === 'spreadsheet_changed') {
            foreach ($matchedChanges as $change) {
                $modifiedTime = $change['file']['modified_time'] ?? null;
                $keySuffix = $modifiedTime !== null ? $modifiedTime : 'hash-' . md5(json_encode($change));
                $idempotencyKey = 'sheets:changed:' . $spreadsheetId . ':' . $keySuffix;

                try {
                    $result = $this->runWorkflow->execute(new RunWorkflowInput(
                        userId: $workflow->userId,
                        workflowId: (int) $workflow->id,
                        triggerPayload: $this->payloadBuilder->changed($spreadsheetId),
                        idempotencyKey: $idempotencyKey,
                        triggerSource: 'poll',
                    ));
                    if (! $result->replayed) {
                        $executed++;
                    }
                } catch (ExecutionAlreadyRunningException $e) {
                    // Safely ignore duplicates
                }
            }
            return StrategyResult::executed($executed);
        }

        // ROW TRIGGERS
        if (empty($matchedChanges)) {
            return StrategyResult::skipped('no_file_changes_detected');
        }

        try {
            $sheetName = $config['sheet_name'] ?? 'Sheet1';
            $uniqueColumnIndex = (int) ($config['unique_column_index'] ?? 0);
            $range = "{$sheetName}!A:Z";
            $values = $this->sheetsClient->getValues($credentials, $spreadsheetId, $range);

            if (empty($values)) {
                return StrategyResult::skipped('sheet_empty');
            }

            // Extract and remove the header row
            $headers = array_shift($values);
            $dataRows = $values;

            if (empty($dataRows)) {
                return StrategyResult::skipped('no_data_rows');
            }

            $currentSnapshot = [];
            $rowDataMap = [];
            foreach ($dataRows as $row) {
                $uniqueId = $row[$uniqueColumnIndex] ?? null;
                if ($uniqueId !== null) {
                    $rowKey = abs(crc32((string) $uniqueId));
                    $currentSnapshot[$rowKey] = hash('sha256', json_encode($row));
                    $rowDataMap[$rowKey] = $row;
                }
            }

            $previousSnapshot = SheetTriggerSnapshotModel::where('workflow_trigger_id', $trigger->id)
                ->where('spreadsheet_id', $spreadsheetId)
                ->where('sheet_name', $sheetName)
                ->pluck('row_hash', 'row_index')
                ->toArray();

            $matched = [];
            if ($trigger->triggerKey === 'new_row_detected') {
                foreach ($currentSnapshot as $rowKey => $hash) {
                    if (!isset($previousSnapshot[$rowKey])) {
                        $matched[] = ['type' => 'new', 'key' => $rowKey, 'hash' => $hash, 'data' => $rowDataMap[$rowKey]];
                    }
                }
            } elseif ($trigger->triggerKey === 'row_updated') {
                foreach ($currentSnapshot as $rowKey => $hash) {
                    if (isset($previousSnapshot[$rowKey]) && $previousSnapshot[$rowKey] !== $hash) {
                        $matched[] = ['type' => 'updated', 'key' => $rowKey, 'hash' => $hash, 'data' => $rowDataMap[$rowKey]];
                    }
                }
            }

            // Save new snapshot
            DB::transaction(function () use ($trigger, $spreadsheetId, $sheetName, $currentSnapshot) {
                SheetTriggerSnapshotModel::where('workflow_trigger_id', $trigger->id)->delete();
                foreach ($currentSnapshot as $rowKey => $hash) {
                    SheetTriggerSnapshotModel::create([
                        'workflow_trigger_id' => $trigger->id,
                        'spreadsheet_id' => $spreadsheetId,
                        'sheet_name' => $sheetName,
                        'row_index' => $rowKey,
                        'row_hash' => $hash,
                    ]);
                }
            });

            foreach ($matched as $match) {
                try {
                    $result = $this->runWorkflow->execute(new RunWorkflowInput(
                        userId: $workflow->userId,
                        workflowId: (int) $workflow->id,
                        triggerPayload: $this->payloadBuilder->row(
                            $spreadsheetId,
                            is_array($headers) ? $headers : [],
                            is_array($match['data']) ? $match['data'] : [],
                            $uniqueColumnIndex,
                        ),
                        idempotencyKey: 'sheets:row:' . $spreadsheetId . ':' . $match['key'] . ':' . $match['hash'],
                        triggerSource: 'poll',
                    ));
                    if (! $result->replayed) {
                        $executed++;
                    }
                } catch (ExecutionAlreadyRunningException $e) {
                    // Safely ignore duplicates
                }
            }
        } catch (\Throwable $e) {
            Log::error('Sheets poll: row processing failed', ['error' => $e->getMessage()]);
            return StrategyResult::skipped('row_processing_failed');
        }

        return StrategyResult::executed($executed);
    }

    private function saveSnapshot(WorkflowTrigger $trigger, $credentials, string $spreadsheetId): void
    {
        $config = $trigger->config;
        $sheetName = $config['sheet_name'] ?? 'Sheet1';
        $uniqueColumnIndex = (int) ($config['unique_column_index'] ?? 0);
        $range = "{$sheetName}!A:Z";
        $values = $this->sheetsClient->getValues($credentials, $spreadsheetId, $range);

        if (empty($values)) {
            return;
        }

        // Extract and remove the header row
        array_shift($values);

        $currentSnapshot = [];
        foreach ($values as $row) {
            $uniqueId = $row[$uniqueColumnIndex] ?? null;
            if ($uniqueId !== null) {
                $rowKey = abs(crc32((string) $uniqueId));
                $currentSnapshot[$rowKey] = hash('sha256', json_encode($row));
            }
        }

        DB::transaction(function () use ($trigger, $spreadsheetId, $sheetName, $currentSnapshot) {
            SheetTriggerSnapshotModel::where('workflow_trigger_id', $trigger->id)->delete();
            foreach ($currentSnapshot as $rowKey => $hash) {
                SheetTriggerSnapshotModel::create([
                    'workflow_trigger_id' => $trigger->id,
                    'spreadsheet_id' => $spreadsheetId,
                    'sheet_name' => $sheetName,
                    'row_index' => $rowKey,
                    'row_hash' => $hash,
                ]);
            }
        });
    }

    private function persistState(WorkflowTrigger $trigger, DateTimeImmutable $now, array $runtimeState): void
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
            nextPollAt: $now->modify('+' . $interval . ' minutes'),
            runtimeState: $runtimeState,
        );
        $this->workflows->saveTrigger($updated);
    }
}
