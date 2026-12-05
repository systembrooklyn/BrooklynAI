<?php

namespace Tests\Feature\Execution\Drive;

use App\Models\User;
use App\Modules\Execution\Application\Services\DriveTriggerPayloadBuilder;
use App\Modules\Automation\Infrastructure\Eloquent\WorkflowModel;
use App\Modules\Automation\Infrastructure\Eloquent\WorkflowTriggerModel;
use App\Modules\Automation\Infrastructure\Repositories\EloquentWorkflowRepository;
use App\Modules\Connections\Core\Repositories\ConnectionRepository;
use App\Modules\Connections\Infrastructure\Eloquent\ConnectionModel;
use App\Modules\Execution\Application\Actions\RunWorkflowAction;
use App\Modules\Execution\Application\Strategies\GoogleDriveChangePollStrategy;
use App\Modules\Execution\Infrastructure\Eloquent\ExecutionModel;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Drive\DriveListAccessibleFilesHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Drive\DriveSearchAccessibleFilesHandler;
use App\Modules\Execution\Infrastructure\Repositories\EloquentExecutionRepository;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Fakes\FakeGoogleCredentialsResolver;
use Tests\Support\Fakes\FakeGoogleDriveClient;
use Tests\TestCase;

/**
 * Drive polling triggers: file_created / file_updated.
 * (No deletion trigger: the Changes API `removed` flag does not
 * reliably distinguish permanent deletion from loss of access.)
 *
 * These are polling triggers (Drive Changes API), not real-time.
 * Mirrors the makeStrategy() harness from
 * GoogleDriveChangePollStrategyTest so the two suites stay consistent.
 */
final class DriveTriggerPollStrategyTest extends TestCase
{
    use RefreshDatabase;

    private const FOLDER = 'folder-123';

    // Created file: created_time == modified_time (first version).
    private function createdChange(string $fileId = 'f-created'): array
    {
        return [
            'file_id' => $fileId,
            'removed' => false,
            'file' => [
                'id' => $fileId,
                'name' => 'new-doc.txt',
                'mime_type' => 'text/plain',
                'parents' => [self::FOLDER],
                'created_time' => '2026-01-01T00:00:00Z',
                'modified_time' => '2026-01-01T00:00:00Z',
            ],
            'change_type' => 'file',
        ];
    }

    // Updated file: modified_time strictly later than created_time.
    private function updatedChange(string $fileId = 'f-updated'): array
    {
        return [
            'file_id' => $fileId,
            'removed' => false,
            'file' => [
                'id' => $fileId,
                'name' => 'edited-doc.txt',
                'mime_type' => 'text/plain',
                'parents' => [self::FOLDER],
                'created_time' => '2026-01-01T00:00:00Z',
                'modified_time' => '2026-01-02T00:00:00Z',
            ],
            'change_type' => 'file',
        ];
    }

    // Deleted file: Drive returns no file metadata for removed changes.
    private function deletedChange(string $fileId = 'f-deleted'): array
    {
        return [
            'file_id' => $fileId,
            'removed' => true,
            'file' => null,
            'change_type' => 'file',
        ];
    }

    private function changesResponse(array $changes): array
    {
        return [
            'changes' => $changes,
            'new_start_page_token' => 'token-2',
            'next_page_token' => null,
        ];
    }

    public function test_file_created_fires_for_created_file_only(): void
    {
        [$strategy, $trigger] = $this->makeStrategy(
            'file_created',
            [$this->changesResponse([$this->createdChange(), $this->updatedChange()])],
        );

        $result = $strategy->process($this->loadWorkflow($trigger), $this->loadTrigger($trigger), new DateTimeImmutable);

        $this->assertTrue($result->executed);
        $this->assertSame(1, $result->executionCount);
        $this->assertDatabaseCount('executions', 1);

        $execution = ExecutionModel::query()->first();
        $this->assertSame('drive:file_created:'.$trigger->workflow_id.':f-created:2026-01-01T00:00:00Z', $execution->idempotency_key);
        $this->assertSame('f-created', $execution->trigger_payload['file_id']);
        $this->assertSame('new-doc.txt', $execution->trigger_payload['file_name']);
        $this->assertSame('file_created', $execution->trigger_payload['change_type']);
        $this->assertFalse($execution->trigger_payload['removed']);
    }

    public function test_file_updated_fires_for_updated_file_only(): void
    {
        [$strategy, $trigger] = $this->makeStrategy(
            'file_updated',
            [$this->changesResponse([$this->createdChange(), $this->updatedChange()])],
        );

        $result = $strategy->process($this->loadWorkflow($trigger), $this->loadTrigger($trigger), new DateTimeImmutable);

        $this->assertTrue($result->executed);
        $this->assertSame(1, $result->executionCount);

        $execution = ExecutionModel::query()->first();
        $this->assertSame('drive:file_updated:'.$trigger->workflow_id.':f-updated:2026-01-02T00:00:00Z', $execution->idempotency_key);
        $this->assertSame('file_updated', $execution->trigger_payload['change_type']);
    }

    public function test_file_created_also_fires_when_created_within_the_poll_interval(): void
    {
        // Created and then edited again before the tick: created_time
        // is recent (inside the 5-minute poll window) even though it
        // no longer equals modified_time.
        $now = new DateTimeImmutable;
        $change = $this->createdChange('f-recent');
        $change['file']['created_time'] = $now->format(DATE_ATOM);
        $change['file']['modified_time'] = $now->modify('+1 minute')->format(DATE_ATOM);

        [$strategy, $trigger] = $this->makeStrategy(
            'file_created',
            [$this->changesResponse([$change])],
        );

        $result = $strategy->process($this->loadWorkflow($trigger), $this->loadTrigger($trigger), $now);

        $this->assertTrue($result->executed);
        $this->assertSame(1, $result->executionCount);
    }

    public function test_created_and_updated_triggers_ignore_removed_changes(): void
    {
        foreach (['file_created', 'file_updated'] as $triggerKey) {
            [$strategy, $trigger] = $this->makeStrategy(
                $triggerKey,
                [$this->changesResponse([$this->deletedChange()])],
            );

            $result = $strategy->process($this->loadWorkflow($trigger), $this->loadTrigger($trigger), new DateTimeImmutable);

            $this->assertFalse($result->executed, "Trigger {$triggerKey} must not fire for a removed change.");
            $this->assertSame(0, $result->executionCount);
        }

        $this->assertDatabaseCount('executions', 0);
    }

    public function test_new_or_updated_still_fires_for_non_removed_and_ignores_removed(): void
    {
        [$strategy, $trigger] = $this->makeStrategy(
            'new_or_updated_file_in_folder',
            [$this->changesResponse([$this->createdChange(), $this->updatedChange(), $this->deletedChange()])],
        );

        $result = $strategy->process($this->loadWorkflow($trigger), $this->loadTrigger($trigger), new DateTimeImmutable);

        $this->assertTrue($result->executed);
        $this->assertSame(2, $result->executionCount);
        $this->assertDatabaseCount('executions', 2);

        // Legacy idempotency format is unchanged.
        $keys = ExecutionModel::query()->pluck('idempotency_key')->all();
        sort($keys);
        $this->assertSame([
            'drive:'.$trigger->workflow_id.':f-created:m:2026-01-01T00:00:00Z',
            'drive:'.$trigger->workflow_id.':f-updated:m:2026-01-02T00:00:00Z',
        ], $keys);
    }

    public function test_same_change_under_different_triggers_gets_different_idempotency_keys(): void
    {
        // The same created change fires the legacy trigger and the
        // file_created trigger; their keys must not collide, so one
        // workflow's execution never deduplicates the other's.
        [$legacy, $legacyTrigger] = $this->makeStrategy(
            'new_or_updated_file_in_folder',
            [$this->changesResponse([$this->createdChange()])],
        );
        $legacy->process($this->loadWorkflow($legacyTrigger), $this->loadTrigger($legacyTrigger), new DateTimeImmutable);
        $legacyKey = ExecutionModel::query()->where('workflow_id', $legacyTrigger->workflow_id)->first()->idempotency_key;

        [$created, $createdTrigger] = $this->makeStrategy(
            'file_created',
            [$this->changesResponse([$this->createdChange()])],
        );
        $created->process($this->loadWorkflow($createdTrigger), $this->loadTrigger($createdTrigger), new DateTimeImmutable);
        $createdKey = ExecutionModel::query()->where('workflow_id', $createdTrigger->workflow_id)->first()->idempotency_key;

        $this->assertNotSame($legacyKey, $createdKey);
        $this->assertStringContainsString('drive:file_created:', $createdKey);
        $this->assertStringNotContainsString('file_created', $legacyKey);
        $this->assertDatabaseCount('executions', 2);
    }

    public function test_repeated_tick_does_not_re_execute_the_same_change(): void
    {
        [$strategy, $trigger] = $this->makeStrategy(
            'file_created',
            [$this->changesResponse([$this->createdChange()])],
        );

        $first = $strategy->process($this->loadWorkflow($trigger), $this->loadTrigger($trigger), new DateTimeImmutable);
        $this->assertSame(1, $first->executionCount);

        // Second tick sees the same change again (fake returns the
        // queued response once, then the empty default) — with the
        // queue exhausted the strategy sees no changes; re-queue the
        // same change to prove idempotency dedup instead.
        $this->lastDrive->listChangesQueue = [$this->changesResponse([$this->createdChange()])];
        $this->lastDrive->nextListChangesReturn = $this->changesResponse([$this->createdChange()]);

        $second = $strategy->process($this->loadWorkflow($trigger), $this->loadTrigger($trigger), new DateTimeImmutable);
        $this->assertSame(0, $second->executionCount);
        $this->assertDatabaseCount('executions', 1);
    }

    public function test_list_handler_passes_page_token_through_and_returns_next_page_token(): void
    {
        $drive = new FakeGoogleDriveClient;
        $drive->nextListFilesReturn = [
            'files' => [['id' => 'f1', 'name' => 'a.txt']],
            'next_page_token' => 'next-abc',
        ];

        $handler = new DriveListAccessibleFilesHandler(new FakeGoogleCredentialsResolver, $drive);
        $result = $handler->handle(1, null, ['page_token' => 'tok-123']);

        $this->assertSame('tok-123', $drive->listFilesCalls[0]['page_token']);
        $this->assertSame('next-abc', $result['next_page_token']);
    }

    public function test_search_handler_passes_page_token_through(): void
    {
        $drive = new FakeGoogleDriveClient;
        $drive->nextListFilesReturn = ['files' => [], 'next_page_token' => 'next-xyz'];

        $handler = new DriveSearchAccessibleFilesHandler(new FakeGoogleCredentialsResolver, $drive);
        $result = $handler->handle(1, null, ['query' => "name contains 'report'", 'page_token' => 'tok-456']);

        $this->assertSame('tok-456', $drive->listFilesCalls[0]['page_token']);
        $this->assertSame('next-xyz', $result['next_page_token']);
    }

    public function test_list_and_search_without_page_token_pass_null_for_first_page(): void
    {
        $drive = new FakeGoogleDriveClient;
        $drive->nextListFilesReturn = ['files' => [], 'next_page_token' => null];

        (new DriveListAccessibleFilesHandler(new FakeGoogleCredentialsResolver, $drive))
            ->handle(1, null, []);
        $this->assertNull($drive->listFilesCalls[0]['page_token']);

        (new DriveSearchAccessibleFilesHandler(new FakeGoogleCredentialsResolver, $drive))
            ->handle(1, null, ['query' => "name contains 'x'"]);
        $this->assertNull($drive->listFilesCalls[1]['page_token']);
    }

    // ---------------------------------------------------------------------

    private ?FakeGoogleDriveClient $lastDrive = null;

    private function makeStrategy(string $triggerKey, array $changesResponses): array
    {
        $user = User::factory()->create();

        $connection = ConnectionModel::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'external_account_id' => 'sub-'.uniqid(),
            'access_token' => 'fake',
            'refresh_token' => 'fake',
            'scopes' => ['https://www.googleapis.com/auth/drive.file'],
            'status' => 'active',
        ]);

        $workflow = WorkflowModel::create([
            'user_id' => $user->id,
            'name' => 'test',
            'status' => 'active',
        ]);

        $trigger = WorkflowTriggerModel::create([
            'workflow_id' => $workflow->id,
            'integration_key' => 'google.drive',
            'trigger_key' => $triggerKey,
            'connection_id' => $connection->id,
            'strategy' => 'poll',
            'config' => ['folder_id' => self::FOLDER],
            'interval_minutes' => 5,
            'runtime_state' => ['page_token' => 'token-1'],
        ]);

        $drive = new FakeGoogleDriveClient;
        $drive->listChangesQueue = $changesResponses;
        $drive->nextStartPageTokenReturn = 'start-token';

        $this->lastDrive = $drive;

        $strategy = new GoogleDriveChangePollStrategy(
            new EloquentWorkflowRepository,
            app(ConnectionRepository::class),
            new EloquentExecutionRepository,
            new FakeGoogleCredentialsResolver,
            $drive,
            new DriveTriggerPayloadBuilder,
            $this->app->make(RunWorkflowAction::class),
        );

        return [$strategy, $trigger];
    }

    private function loadWorkflow(WorkflowTriggerModel $trigger): \App\Modules\Automation\Core\Entities\Workflow
    {
        $repo = new EloquentWorkflowRepository;
        $workflowModel = WorkflowModel::findOrFail($trigger->workflow_id);
        $workflow = $repo->findForUser((int) $workflowModel->user_id, (int) $workflowModel->id);

        $this->assertNotNull($workflow, 'Workflow could not be loaded for trigger '.$trigger->id);

        return $workflow;
    }

    private function loadTrigger(WorkflowTriggerModel $trigger): \App\Modules\Automation\Core\Entities\WorkflowTrigger
    {
        $repo = new EloquentWorkflowRepository;
        $entity = $repo->findTriggerForWorkflow((int) $trigger->workflow_id);

        $this->assertNotNull($entity, 'Trigger entity could not be loaded for trigger '.$trigger->id);

        return $entity;
    }
}
