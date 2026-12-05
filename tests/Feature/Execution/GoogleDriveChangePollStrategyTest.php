<?php

namespace Tests\Feature\Execution;

use App\Models\User;
use App\Modules\Execution\Application\Services\DriveTriggerPayloadBuilder;
use App\Modules\Automation\Infrastructure\Eloquent\WorkflowModel;
use App\Modules\Automation\Infrastructure\Eloquent\WorkflowTriggerModel;
use App\Modules\Automation\Infrastructure\Repositories\EloquentWorkflowRepository;
use App\Modules\Connections\Core\Repositories\ConnectionRepository;
use App\Modules\Connections\Infrastructure\Eloquent\ConnectionModel;
use App\Modules\Execution\Application\Actions\RunWorkflowAction;
use App\Modules\Execution\Application\Strategies\GoogleDriveChangePollStrategy;
use App\Modules\Execution\Infrastructure\Repositories\EloquentExecutionRepository;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Fakes\FakeGoogleCredentialsResolver;
use Tests\Support\Fakes\FakeGoogleDriveClient;
use Tests\TestCase;

final class GoogleDriveChangePollStrategyTest extends TestCase
{
    use RefreshDatabase;

    public function test_obsolete_triggers_are_safely_skipped(): void
    {
        // file_created / file_updated are real triggers now (see
        // DriveTriggerPollStrategyTest); only genuinely unknown keys
        // are obsolete.
        $obsoleteTriggers = ['file_removed_from_access', 'unknown_trigger'];

        foreach ($obsoleteTriggers as $triggerKey) {
            [$strategy, $trigger] = $this->makeStrategy(
                triggerKey: $triggerKey,
                initialRuntimeState: ['page_token' => 'token-1'],
                changesResponses: [],
                config: []
            );

            $result = $strategy->process($this->loadWorkflow($trigger), $this->loadTrigger($trigger), new DateTimeImmutable);

            $this->assertFalse($result->executed, "Trigger {$triggerKey} should not execute.");
            $this->assertSame('obsolete_trigger', $result->reason, "Trigger {$triggerKey} did not return obsolete_trigger.");
        }
    }

    public function test_missing_folder_id_throws_exception(): void
    {
        [$strategy, $trigger] = $this->makeStrategy(
            triggerKey: 'new_or_updated_file_in_folder',
            initialRuntimeState: ['page_token' => 'token-1'],
            changesResponses: [],
            config: []
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('folder_id is required for this trigger.');

        $strategy->process($this->loadWorkflow($trigger), $this->loadTrigger($trigger), new DateTimeImmutable);
    }

    public function test_empty_folder_id_throws_exception(): void
    {
        [$strategy, $trigger] = $this->makeStrategy(
            triggerKey: 'new_or_updated_file_in_folder',
            initialRuntimeState: ['page_token' => 'token-1'],
            changesResponses: [],
            config: ['folder_id' => '   ']
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('folder_id is required for this trigger.');

        $strategy->process($this->loadWorkflow($trigger), $this->loadTrigger($trigger), new DateTimeImmutable);
    }

    public function test_first_call_initializes_page_token(): void
    {
        [$strategy, $trigger] = $this->makeStrategy(
            triggerKey: 'new_or_updated_file_in_folder',
            initialRuntimeState: null,
            startTokenReturn: 'start-token-1',
            changesResponses: [],
            config: ['folder_id' => 'folder-123']
        );

        $result = $strategy->process($this->loadWorkflow($trigger), $this->loadTrigger($trigger), new DateTimeImmutable);

        $this->assertFalse($result->executed);
        $this->assertSame('page_token_initialized', $result->reason);

        $refreshed = WorkflowTriggerModel::query()->where('id', $trigger->id)->first();
        $this->assertSame('start-token-1', $refreshed->runtime_state['page_token'] ?? null);
    }

    public function test_filters_changes_strictly_by_folder(): void
    {
        [$strategy, $trigger] = $this->makeStrategy(
            triggerKey: 'new_or_updated_file_in_folder',
            initialRuntimeState: ['page_token' => 'token-1'],
            changesResponses: [
                [
                    'changes' => [
                        [
                            'file_id' => 'inside',
                            'removed' => false,
                            'file' => ['id' => 'inside', 'parents' => ['folder-123'], 'modified_time' => '2026-01-01T00:00:00Z'],
                            'change_type' => 'file',
                        ],
                        [
                            'file_id' => 'outside',
                            'removed' => false,
                            'file' => ['id' => 'outside', 'parents' => ['folder-999'], 'modified_time' => '2026-01-01T00:00:00Z'],
                            'change_type' => 'file',
                        ],
                        [
                            'file_id' => 'noparents',
                            'removed' => false,
                            'file' => ['id' => 'noparents', 'parents' => [], 'modified_time' => '2026-01-01T00:00:00Z'],
                            'change_type' => 'file',
                        ],
                        [
                            'file_id' => 'missingdata',
                            'removed' => false,
                            'file' => null,
                            'change_type' => 'file',
                        ]
                    ],
                    'new_start_page_token' => 'token-2',
                    'next_page_token' => null,
                ],
            ],
            config: ['folder_id' => 'folder-123']
        );

        $result = $strategy->process($this->loadWorkflow($trigger), $this->loadTrigger($trigger), new DateTimeImmutable);

        $this->assertTrue($result->executed);
        $this->assertSame(1, $result->executionCount); // Only 'inside'

        $this->assertDatabaseCount('executions', 1);
    }

    public function test_pagination_processes_all_pages(): void
    {
        [$strategy, $trigger] = $this->makeStrategy(
            triggerKey: 'new_or_updated_file_in_folder',
            initialRuntimeState: ['page_token' => 'page-1'],
            changesResponses: [
                [
                    'changes' => [
                        [
                            'file_id' => 'f1',
                            'removed' => false,
                            'file' => ['id' => 'f1', 'parents' => ['folder-123'], 'modified_time' => '1'],
                            'change_type' => 'file',
                        ],
                    ],
                    'new_start_page_token' => null,
                    'next_page_token' => 'page-2',
                ],
                [
                    'changes' => [
                        [
                            'file_id' => 'f2',
                            'removed' => false,
                            'file' => ['id' => 'f2', 'parents' => ['folder-123'], 'modified_time' => '2'],
                            'change_type' => 'file',
                        ],
                    ],
                    'new_start_page_token' => 'final-token',
                    'next_page_token' => null,
                ],
            ],
            config: ['folder_id' => 'folder-123']
        );

        $result = $strategy->process($this->loadWorkflow($trigger), $this->loadTrigger($trigger), new DateTimeImmutable);

        $this->assertTrue($result->executed);
        $this->assertSame(2, $result->executionCount);

        $this->assertDatabaseCount('executions', 2);

        $refreshed = WorkflowTriggerModel::query()->where('id', $trigger->id)->first();
        $this->assertSame('final-token', $refreshed->runtime_state['page_token'] ?? null);
    }

    public function test_pagination_resumes_next_tick_when_max_pages_reached(): void
    {
        $this->assertSame(10, (new \ReflectionClassConstant(
            GoogleDriveChangePollStrategy::class,
            'MAX_PAGES_PER_TICK'
        ))->getValue(), 'This test assumes MAX_PAGES_PER_TICK = 10. Update the test if the constant changes.');

        $changesResponses = [];
        for ($i = 1; $i <= 15; $i++) {
            $changesResponses[] = [
                'changes' => [
                    [
                        'file_id' => 'file-'.$i,
                        'removed' => false,
                        'file' => ['id' => 'file-'.$i, 'name' => 'doc-'.$i, 'parents' => ['folder-123'], 'modified_time' => (string) $i],
                        'change_type' => 'file',
                    ],
                ],
                'new_start_page_token' => $i === 15 ? 'final-token' : null,
                'next_page_token' => $i < 15 ? 'page-'.($i + 1) : null,
            ];
        }

        [$strategy, $trigger] = $this->makeStrategy(
            triggerKey: 'new_or_updated_file_in_folder',
            initialRuntimeState: ['page_token' => 'page-1'],
            changesResponses: $changesResponses,
            config: ['folder_id' => 'folder-123']
        );

        $drive = $this->lastDrive;
        $this->assertNotNull($drive);

        // Tick 1
        $result1 = $strategy->process(
            $this->loadWorkflow($trigger),
            $this->loadTrigger($trigger),
            new DateTimeImmutable,
        );

        $this->assertTrue($result1->executed);
        $this->assertSame(10, $result1->executionCount);
        $this->assertCount(10, $drive->listChangesCalls);
        $this->assertSame('page-1', $drive->listChangesCalls[0]['page_token']);
        $this->assertSame('page-10', $drive->listChangesCalls[9]['page_token']);

        $refreshed1 = WorkflowTriggerModel::query()->where('id', $trigger->id)->first();
        $this->assertSame('page-11', $refreshed1->runtime_state['page_token'] ?? null);
        $this->assertDatabaseCount('executions', 10);

        // Tick 2
        $result2 = $strategy->process(
            $this->loadWorkflow($trigger),
            $this->loadTrigger($trigger),
            new DateTimeImmutable,
        );

        $this->assertTrue($result2->executed);
        $this->assertSame(5, $result2->executionCount);
        $this->assertCount(15, $drive->listChangesCalls);
        $this->assertSame('page-11', $drive->listChangesCalls[10]['page_token']);

        $refreshed2 = WorkflowTriggerModel::query()->where('id', $trigger->id)->first();
        $this->assertSame('final-token', $refreshed2->runtime_state['page_token'] ?? null);
        $this->assertDatabaseCount('executions', 15);

        $keys = \App\Modules\Execution\Infrastructure\Eloquent\ExecutionModel::query()
            ->where('workflow_id', $trigger->workflow_id)
            ->pluck('idempotency_key')
            ->all();

        $this->assertCount(15, array_unique($keys));
    }

    public function test_unsupported_integration_is_skipped(): void
    {
        $user = User::factory()->create();

        $workflow = WorkflowModel::create([
            'user_id' => $user->id,
            'name' => 'test',
            'status' => 'active',
        ]);

        $trigger = WorkflowTriggerModel::create([
            'workflow_id' => $workflow->id,
            'integration_key' => 'google.gmail',
            'trigger_key' => 'new_email_received',
            'connection_id' => null,
            'strategy' => 'poll',
            'config' => [],
            'interval_minutes' => 5,
            'runtime_state' => ['page_token' => 'token-1'],
        ]);

        $repo = new EloquentWorkflowRepository;
        $workflowEntity = $repo->findForUser((int) $user->id, (int) $workflow->id);
        $triggerEntity = $repo->findTriggerForWorkflow((int) $workflow->id);

        $strategy = new GoogleDriveChangePollStrategy(
            $repo,
            app(ConnectionRepository::class),
            new EloquentExecutionRepository,
            new FakeGoogleCredentialsResolver,
            new FakeGoogleDriveClient,
            new DriveTriggerPayloadBuilder,
            $this->app->make(RunWorkflowAction::class),
        );

        $result = $strategy->process($workflowEntity, $triggerEntity, new DateTimeImmutable);

        $this->assertFalse($result->executed);
        $this->assertSame('unsupported_integration', $result->reason);
        $this->assertDatabaseCount('executions', 0);
    }

    // ---------------------------------------------------------------------

    private ?FakeGoogleDriveClient $lastDrive = null;

    private function makeStrategy(
        string $triggerKey,
        ?array $initialRuntimeState,
        array $changesResponses,
        array $config = [],
        string $startTokenReturn = 'start-token',
    ): array {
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
            'config' => $config,
            'interval_minutes' => 5,
            'runtime_state' => $initialRuntimeState,
        ]);

        $drive = new FakeGoogleDriveClient;
        $drive->listChangesQueue = $changesResponses;
        $drive->nextStartPageTokenReturn = $startTokenReturn;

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
