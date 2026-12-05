<?php

namespace Tests\Feature\Execution;

use App\Models\User;
use App\Modules\Execution\Application\Services\FormsTriggerPayloadBuilder;
use App\Modules\Automation\Core\Entities\Workflow;
use App\Modules\Automation\Core\Entities\WorkflowTrigger;
use App\Modules\Automation\Infrastructure\Eloquent\WorkflowModel;
use App\Modules\Automation\Infrastructure\Eloquent\WorkflowTriggerModel;
use App\Modules\Automation\Infrastructure\Repositories\EloquentWorkflowRepository;
use App\Modules\Execution\Application\Actions\RunWorkflowAction;
use App\Modules\Execution\Application\Strategies\GoogleFormsResponsePollStrategy;
use App\Modules\Execution\Infrastructure\Eloquent\ExecutionModel;
use App\Modules\Execution\Infrastructure\Repositories\EloquentExecutionRepository;
use DateTimeImmutable;
use Google\Service\Exception as GoogleServiceException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Fakes\FakeGoogleCredentialsResolver;
use Tests\Support\Fakes\FakeGoogleFormsClient;
use Tests\TestCase;

final class GoogleFormsResponsePollStrategyTest extends TestCase
{
    use RefreshDatabase;

    private const NOW = '2026-11-28T12:00:00Z';

    // ------------------------------------------------------------------
    // Baseline
    // ------------------------------------------------------------------

    public function test_first_poll_initializes_cursor_and_executes_nothing(): void
    {
        $now = new DateTimeImmutable(self::NOW);
        $client = new FakeGoogleFormsClient;
        $trigger = $this->seedTrigger(null);

        $result = $this->strategy($client)->process(
            $this->loadWorkflow($trigger),
            $this->loadTrigger($trigger),
            $now,
        );

        $this->assertFalse($result->executed);
        $this->assertSame('baseline_initialized', $result->reason);
        $this->assertDatabaseCount('executions', 0);
        $this->assertCount(0, $client->listResponsesCalls);

        $refreshed = WorkflowTriggerModel::query()->findOrFail($trigger->id);
        $this->assertSame($now->getTimestamp(), $refreshed->runtime_state['last_seen_submit_time']);
        $this->assertNotNull($refreshed->next_poll_at);
    }

    // ------------------------------------------------------------------
    // Cursor + counting
    // ------------------------------------------------------------------

    public function test_new_response_executes_and_advances_cursor(): void
    {
        $now = new DateTimeImmutable(self::NOW);
        $submitted = $now->getTimestamp() - 60;

        $client = new FakeGoogleFormsClient;
        $client->nextListResponsesReturn = $this->page([$this->response('r1', $submitted)]);

        $trigger = $this->seedTrigger([
            'last_seen_submit_time' => $now->getTimestamp() - 600,
        ]);

        $result = $this->strategy($client)->process(
            $this->loadWorkflow($trigger),
            $this->loadTrigger($trigger),
            $now,
        );

        $this->assertSame(1, $result->executionCount);
        $this->assertDatabaseCount('executions', 1);
        $this->assertDatabaseHas('executions', [
            'workflow_id' => $trigger->workflow_id,
            'idempotency_key' => 'forms:response:form-1:r1',
            'status' => 'completed',
            'trigger_source' => 'poll',
        ]);

        $refreshed = WorkflowTriggerModel::query()->findOrFail($trigger->id);
        $this->assertSame($submitted, $refreshed->runtime_state['last_seen_submit_time']);
        $this->assertNull($refreshed->runtime_state['page_token']);
    }

    public function test_completed_execution_is_not_counted_again(): void
    {
        $now = new DateTimeImmutable(self::NOW);
        $submitted = $now->getTimestamp() - 60;

        $client = new FakeGoogleFormsClient;
        $client->nextListResponsesReturn = $this->page([$this->response('r1', $submitted)]);

        $trigger = $this->seedTrigger([
            'last_seen_submit_time' => $now->getTimestamp() - 600,
        ]);
        $this->seedExecution($trigger, 'forms:response:form-1:r1', 'completed');

        $result = $this->strategy($client)->process(
            $this->loadWorkflow($trigger),
            $this->loadTrigger($trigger),
            $now,
        );

        $this->assertSame(0, $result->executionCount);
        $this->assertDatabaseCount('executions', 1);

        $refreshed = WorkflowTriggerModel::query()->findOrFail($trigger->id);
        $this->assertSame($submitted, $refreshed->runtime_state['last_seen_submit_time']);
    }

    public function test_responses_sharing_a_timestamp_all_execute(): void
    {
        $now = new DateTimeImmutable(self::NOW);
        $submitted = $now->getTimestamp() - 120;

        $client = new FakeGoogleFormsClient;
        $client->nextListResponsesReturn = $this->page([
            $this->response('rB', $submitted),
            $this->response('rA', $submitted),
        ]);

        $trigger = $this->seedTrigger([
            'last_seen_submit_time' => $now->getTimestamp() - 600,
        ]);

        $result = $this->strategy($client)->process(
            $this->loadWorkflow($trigger),
            $this->loadTrigger($trigger),
            $now,
        );

        $this->assertSame(2, $result->executionCount);
        $this->assertDatabaseCount('executions', 2);

        $refreshed = WorkflowTriggerModel::query()->findOrFail($trigger->id);
        $this->assertSame($submitted, $refreshed->runtime_state['last_seen_submit_time']);
    }

    public function test_filter_uses_rfc3339_utc_zulu(): void
    {
        $now = new DateTimeImmutable(self::NOW);
        $client = new FakeGoogleFormsClient;
        $trigger = $this->seedTrigger([
            'last_seen_submit_time' => $now->getTimestamp() - 600,
        ]);

        $this->strategy($client)->process(
            $this->loadWorkflow($trigger),
            $this->loadTrigger($trigger),
            $now,
        );

        $this->assertCount(1, $client->listResponsesCalls);
        $filter = (string) $client->listResponsesCalls[0]['filter'];
        $this->assertMatchesRegularExpression(
            '/^timestamp >= \d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/',
            $filter,
        );
        $this->assertStringNotContainsString('+00:00', $filter);
    }

    public function test_unrelated_runtime_state_keys_are_preserved(): void
    {
        $now = new DateTimeImmutable(self::NOW);
        $client = new FakeGoogleFormsClient;
        $client->nextListResponsesReturn = $this->page([
            $this->response('r1', $now->getTimestamp() - 60),
        ]);

        $trigger = $this->seedTrigger([
            'last_seen_submit_time' => $now->getTimestamp() - 600,
            'operator_note' => 'keep-me',
        ]);

        $this->strategy($client)->process(
            $this->loadWorkflow($trigger),
            $this->loadTrigger($trigger),
            $now,
        );

        $refreshed = WorkflowTriggerModel::query()->findOrFail($trigger->id);
        $this->assertSame('keep-me', $refreshed->runtime_state['operator_note']);
    }

    // ------------------------------------------------------------------
    // Continuation — no starvation
    // ------------------------------------------------------------------

    public function test_budget_persists_continuation_and_next_tick_drains_it(): void
    {
        $now = new DateTimeImmutable(self::NOW);
        $cursor = $now->getTimestamp() - 600;

        // Page 1: 50 new responses == MAX_EXECUTIONS_PER_TICK, more pages left.
        $page1 = [];
        for ($i = 1; $i <= 50; $i++) {
            $page1[] = $this->response('r' . str_pad((string) $i, 3, '0', STR_PAD_LEFT), $cursor + $i);
        }
        $page2 = [$this->response('r051', $cursor + 51)];

        $trigger = $this->seedTrigger(['last_seen_submit_time' => $cursor]);

        $client1 = new FakeGoogleFormsClient;
        $client1->listResponsesQueue = [
            $this->page($page1, 'p2'),
            $this->page($page2),
        ];

        $first = $this->strategy($client1)->process(
            $this->loadWorkflow($trigger),
            $this->loadTrigger($trigger),
            $now,
        );

        $this->assertSame(50, $first->executionCount);
        $this->assertDatabaseCount('executions', 50);

        $afterFirst = WorkflowTriggerModel::query()->findOrFail($trigger->id);
        $this->assertSame($cursor, $afterFirst->runtime_state['last_seen_submit_time'], 'Cursor must not advance mid-window.');
        $this->assertSame('p2', $afterFirst->runtime_state['page_token']);
        // window_start stores the filter lower bound: cursor - OVERLAP (300s).
        $this->assertSame($cursor - 300, $afterFirst->runtime_state['window_start']);
        $this->assertSame($cursor + 50, $afterFirst->runtime_state['window_max_submit_time']);

        // Tick 2 resumes the SAME window from the stored token.
        $client2 = new FakeGoogleFormsClient;
        $client2->listResponsesQueue = [$this->page($page2)];

        $second = $this->strategy($client2)->process(
            $this->loadWorkflow($trigger),
            $this->loadTrigger($trigger),
            $now,
        );

        $this->assertSame(1, $second->executionCount);
        $this->assertDatabaseCount('executions', 51);
        $this->assertSame('p2', $client2->listResponsesCalls[0]['page_token']);
        $this->assertSame(
            $client1->listResponsesCalls[0]['filter'],
            $client2->listResponsesCalls[0]['filter'],
            'Resumed window must use the identical filter lower bound.',
        );

        $afterSecond = WorkflowTriggerModel::query()->findOrFail($trigger->id);
        $this->assertSame($cursor + 51, $afterSecond->runtime_state['last_seen_submit_time']);
        $this->assertNull($afterSecond->runtime_state['page_token']);
        $this->assertNull($afterSecond->runtime_state['window_start']);
    }

    public function test_rejected_continuation_restarts_window_without_advancing(): void
    {
        $now = new DateTimeImmutable(self::NOW);
        $cursor = $now->getTimestamp() - 600;

        $trigger = $this->seedTrigger([
            'last_seen_submit_time' => $cursor,
            'page_token' => 'stale-token',
            'window_start' => $cursor - 300,
            'window_max_submit_time' => $cursor + 10,
        ]);

        $client = new FakeGoogleFormsClient;
        $client->listThrows = new GoogleServiceException('Invalid page token', 400);

        $result = $this->strategy($client)->process(
            $this->loadWorkflow($trigger),
            $this->loadTrigger($trigger),
            $now,
        );

        $this->assertSame('pagination_restarted', $result->reason);
        $this->assertDatabaseCount('executions', 0);

        $refreshed = WorkflowTriggerModel::query()->findOrFail($trigger->id);
        $this->assertSame($cursor, $refreshed->runtime_state['last_seen_submit_time']);
        $this->assertNull($refreshed->runtime_state['page_token']);
    }

    // ------------------------------------------------------------------
    // Retry chain
    // ------------------------------------------------------------------

    public function test_failed_root_blocks_cursor_and_later_responses(): void
    {
        $now = new DateTimeImmutable(self::NOW);
        $cursor = $now->getTimestamp() - 600;

        $client = new FakeGoogleFormsClient;
        $client->nextListResponsesReturn = $this->page([
            $this->response('r1', $cursor + 10),
            $this->response('r2', $cursor + 20),
        ]);

        $trigger = $this->seedTrigger(['last_seen_submit_time' => $cursor]);
        $this->seedExecution($trigger, 'forms:response:form-1:r1', 'failed');

        $result = $this->strategy($client)->process(
            $this->loadWorkflow($trigger),
            $this->loadTrigger($trigger),
            $now,
        );

        $this->assertSame('response_in_flight', $result->reason);
        $this->assertDatabaseCount('executions', 1);

        $refreshed = WorkflowTriggerModel::query()->findOrFail($trigger->id);
        $this->assertSame($cursor, $refreshed->runtime_state['last_seen_submit_time']);
        $this->assertNull($refreshed->runtime_state['page_token']);
    }

    public function test_completed_retry_child_unblocks_the_cursor(): void
    {
        $now = new DateTimeImmutable(self::NOW);
        $submitted = $now->getTimestamp() - 120;

        $client = new FakeGoogleFormsClient;
        $client->nextListResponsesReturn = $this->page([$this->response('r1', $submitted)]);

        $trigger = $this->seedTrigger([
            'last_seen_submit_time' => $now->getTimestamp() - 600,
        ]);

        $root = $this->seedExecution($trigger, 'forms:response:form-1:r1', 'failed', 1);
        $this->seedExecution($trigger, 'forms:response:form-1:r1#r1', 'completed', 0, (int) $root->id);

        $result = $this->strategy($client)->process(
            $this->loadWorkflow($trigger),
            $this->loadTrigger($trigger),
            $now,
        );

        $this->assertSame(0, $result->executionCount);
        $this->assertDatabaseCount('executions', 2);

        $refreshed = WorkflowTriggerModel::query()->findOrFail($trigger->id);
        $this->assertSame($submitted, $refreshed->runtime_state['last_seen_submit_time']);
    }

    public function test_exhausted_budget_with_missing_child_stays_blocked(): void
    {
        $now = new DateTimeImmutable(self::NOW);
        $cursor = $now->getTimestamp() - 600;

        $client = new FakeGoogleFormsClient;
        $client->nextListResponsesReturn = $this->page([
            $this->response('r1', $cursor + 10),
        ]);

        $trigger = $this->seedTrigger(['last_seen_submit_time' => $cursor]);
        $this->seedExecution($trigger, 'forms:response:form-1:r1', 'failed', 3);

        $result = $this->strategy($client)->process(
            $this->loadWorkflow($trigger),
            $this->loadTrigger($trigger),
            $now,
        );

        $this->assertSame('response_blocked', $result->reason);

        $refreshed = WorkflowTriggerModel::query()->findOrFail($trigger->id);
        $this->assertSame($cursor, $refreshed->runtime_state['last_seen_submit_time']);
    }

    public function test_running_retry_child_keeps_response_in_flight(): void
    {
        $now = new DateTimeImmutable(self::NOW);
        $cursor = $now->getTimestamp() - 600;

        $client = new FakeGoogleFormsClient;
        $client->nextListResponsesReturn = $this->page([
            $this->response('r1', $cursor + 10),
        ]);

        $trigger = $this->seedTrigger(['last_seen_submit_time' => $cursor]);
        $root = $this->seedExecution($trigger, 'forms:response:form-1:r1', 'failed', 1);
        $this->seedExecution($trigger, 'forms:response:form-1:r1#r1', 'running', 0, (int) $root->id);

        $result = $this->strategy($client)->process(
            $this->loadWorkflow($trigger),
            $this->loadTrigger($trigger),
            $now,
        );

        $this->assertSame('response_in_flight', $result->reason);

        $refreshed = WorkflowTriggerModel::query()->findOrFail($trigger->id);
        $this->assertSame($cursor, $refreshed->runtime_state['last_seen_submit_time']);
    }

    // ------------------------------------------------------------------
    // Guards
    // ------------------------------------------------------------------

    public function test_malformed_response_blocks_the_window(): void
    {
        $now = new DateTimeImmutable(self::NOW);
        $cursor = $now->getTimestamp() - 600;

        $client = new FakeGoogleFormsClient;
        $client->nextListResponsesReturn = $this->page([
            ['response_id' => '', 'last_submitted_time' => gmdate('Y-m-d\TH:i:s\Z', $cursor + 10)],
        ]);

        $trigger = $this->seedTrigger(['last_seen_submit_time' => $cursor]);

        $result = $this->strategy($client)->process(
            $this->loadWorkflow($trigger),
            $this->loadTrigger($trigger),
            $now,
        );

        $this->assertSame('malformed_response_payload', $result->reason);
        $this->assertDatabaseCount('executions', 0);

        $refreshed = WorkflowTriggerModel::query()->findOrFail($trigger->id);
        $this->assertSame($cursor, $refreshed->runtime_state['last_seen_submit_time']);
    }

    public function test_missing_form_id_throws(): void
    {
        $trigger = $this->seedTrigger(['last_seen_submit_time' => 1], config: []);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('form_id is required for this trigger.');

        $this->strategy(new FakeGoogleFormsClient)->process(
            $this->loadWorkflow($trigger),
            $this->loadTrigger($trigger),
            new DateTimeImmutable(self::NOW),
        );
    }

    public function test_unsupported_trigger_is_skipped(): void
    {
        $trigger = $this->seedTrigger(['last_seen_submit_time' => 1], triggerKey: 'something_else');

        $result = $this->strategy(new FakeGoogleFormsClient)->process(
            $this->loadWorkflow($trigger),
            $this->loadTrigger($trigger),
            new DateTimeImmutable(self::NOW),
        );

        $this->assertSame('unsupported_trigger', $result->reason);
        $this->assertDatabaseCount('executions', 0);
    }

    public function test_transient_provider_failure_leaves_cursor_unchanged(): void
    {
        $now = new DateTimeImmutable(self::NOW);
        $cursor = $now->getTimestamp() - 600;

        $client = new FakeGoogleFormsClient;
        $client->listThrows = new GoogleServiceException('Rate limited', 429);

        $trigger = $this->seedTrigger(['last_seen_submit_time' => $cursor]);

        $result = $this->strategy($client)->process(
            $this->loadWorkflow($trigger),
            $this->loadTrigger($trigger),
            $now,
        );

        $this->assertSame('forms_transient_failure', $result->reason);
        $this->assertDatabaseCount('executions', 0);

        $refreshed = WorkflowTriggerModel::query()->findOrFail($trigger->id);
        $this->assertSame($cursor, $refreshed->runtime_state['last_seen_submit_time']);
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function strategy(FakeGoogleFormsClient $client): GoogleFormsResponsePollStrategy
    {
        return new GoogleFormsResponsePollStrategy(
            new EloquentWorkflowRepository,
            new EloquentExecutionRepository,
            new FakeGoogleCredentialsResolver,
            $client,
            new FormsTriggerPayloadBuilder,
            $this->app->make(RunWorkflowAction::class),
        );
    }

    /**
     * @param  array<string, mixed>|null  $runtimeState
     * @param  array<string, mixed>  $config
     */
    private function seedTrigger(
        ?array $runtimeState,
        array $config = ['form_id' => 'form-1'],
        string $triggerKey = 'new_form_response',
    ): WorkflowTriggerModel {
        $user = User::factory()->create();

        $workflow = WorkflowModel::create([
            'user_id' => $user->id,
            'name' => 'forms-wf-' . uniqid(),
            'status' => 'active',
        ]);

        return WorkflowTriggerModel::create([
            'workflow_id' => $workflow->id,
            'integration_key' => 'google.forms',
            'trigger_key' => $triggerKey,
            'connection_id' => null,
            'strategy' => 'poll',
            'config' => $config,
            'interval_minutes' => 5,
            'runtime_state' => $runtimeState,
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $responses
     * @return array<string, mixed>
     */
    private function page(array $responses, ?string $nextPageToken = null): array
    {
        return ['responses' => $responses, 'next_page_token' => $nextPageToken];
    }

    /**
     * @return array<string, mixed>
     */
    private function response(string $id, int $epoch): array
    {
        $iso = gmdate('Y-m-d\TH:i:s\Z', $epoch);

        return [
            'response_id' => $id,
            'create_time' => $iso,
            'last_submitted_time' => $iso,
            'respondent_email' => 'respondent@example.com',
            'answers' => [],
        ];
    }

    private function seedExecution(
        WorkflowTriggerModel $trigger,
        string $key,
        string $status,
        int $retryAttempts = 0,
        ?int $retryOfId = null,
    ): ExecutionModel {
        $workflow = WorkflowModel::query()->findOrFail($trigger->workflow_id);

        $execution = new ExecutionModel;
        $execution->workflow_id = $trigger->workflow_id;
        $execution->user_id = $workflow->user_id;
        $execution->status = $status;
        $execution->trigger_source = 'poll';
        $execution->trigger_payload = [];
        $execution->workflow_snapshot = ['workflow' => [], 'trigger' => null, 'steps' => []];
        $execution->idempotency_key = $key;
        $execution->retry_attempts = $retryAttempts;
        $execution->retry_of_id = $retryOfId;
        $execution->save();

        return $execution;
    }

    private function loadWorkflow(WorkflowTriggerModel $trigger): Workflow
    {
        $model = WorkflowModel::query()->findOrFail($trigger->workflow_id);
        $entity = (new EloquentWorkflowRepository)->findForUser((int) $model->user_id, (int) $model->id);
        $this->assertNotNull($entity);

        return $entity;
    }

    private function loadTrigger(WorkflowTriggerModel $trigger): WorkflowTrigger
    {
        $entity = (new EloquentWorkflowRepository)->findTriggerForWorkflow((int) $trigger->workflow_id);
        $this->assertNotNull($entity);

        return $entity;
    }
}
