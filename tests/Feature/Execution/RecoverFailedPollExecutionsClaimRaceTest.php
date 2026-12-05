<?php

namespace Tests\Feature\Execution;

use App\Models\User;
use App\Modules\Automation\Core\ValueObjects\WorkflowStatus;
use App\Modules\Automation\Infrastructure\Eloquent\WorkflowModel;
use App\Modules\Execution\Core\Repositories\ExecutionRepository;
use App\Modules\Execution\Infrastructure\Eloquent\ExecutionModel;
use App\Modules\Execution\Infrastructure\Jobs\RunWorkflowJob;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * The recovery command scans failed ROOT executions and never re-reads the
 * outcome of the children it dispatched. A child can complete between
 * listFailedPollExecutionRoots() and claimFailedPollExecution(), so the
 * listing predicate alone cannot prevent a redundant retry. These tests
 * exercise the claim directly.
 */
final class RecoverFailedPollExecutionsClaimRaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_claim_is_refused_when_a_child_completed_after_listing(): void
    {
        [$workflowId, $userId] = $this->workflow();
        $root = $this->failedRoot($workflowId, $userId, 'forms:response:f1:r1', 1);

        $repo = app(ExecutionRepository::class);

        // Listing sees no children, so the root is a candidate.
        $candidates = $repo->listFailedPollExecutionRoots(100, 3, new DateTimeImmutable);
        $this->assertCount(1, $candidates);

        // The child completes in the window between listing and claiming.
        $this->child($workflowId, $userId, 'forms:response:f1:r1#r1', 'completed', (int) $root->id);

        $this->assertFalse(
            $repo->claimFailedPollExecution((int) $root->id, 1, 3),
            'Claim must re-check for a completed child, not trust the listing.',
        );

        $root->refresh();
        $this->assertSame(1, (int) $root->retry_attempts, 'Counter must not advance.');
    }

    public function test_command_does_not_dispatch_when_child_completed(): void
    {
        Queue::fake();

        [$workflowId, $userId] = $this->workflow();
        $root = $this->failedRoot($workflowId, $userId, 'forms:response:f1:r2', 1);
        $this->child($workflowId, $userId, 'forms:response:f1:r2#r1', 'completed', (int) $root->id);

        $this->artisan('workflows:recover-failed-poll-executions')->assertSuccessful();

        Queue::assertNotPushed(RunWorkflowJob::class);
    }

    public function test_claim_succeeds_when_children_only_failed(): void
    {
        [$workflowId, $userId] = $this->workflow();
        $root = $this->failedRoot($workflowId, $userId, 'forms:response:f1:r3', 1);
        $this->child($workflowId, $userId, 'forms:response:f1:r3#r1', 'failed', (int) $root->id);

        $repo = app(ExecutionRepository::class);

        $this->assertTrue($repo->claimFailedPollExecution((int) $root->id, 1, 3));

        $root->refresh();
        $this->assertSame(2, (int) $root->retry_attempts);
    }

    public function test_stale_observed_counter_is_refused(): void
    {
        [$workflowId, $userId] = $this->workflow();
        $root = $this->failedRoot($workflowId, $userId, 'forms:response:f1:r4', 2);

        $repo = app(ExecutionRepository::class);

        $this->assertFalse($repo->claimFailedPollExecution((int) $root->id, 1, 3));
        $this->assertTrue($repo->claimFailedPollExecution((int) $root->id, 2, 3));
    }

    public function test_exhausted_counter_is_refused(): void
    {
        [$workflowId, $userId] = $this->workflow();
        $root = $this->failedRoot($workflowId, $userId, 'forms:response:f1:r5', 3);

        $this->assertFalse(
            app(ExecutionRepository::class)->claimFailedPollExecution((int) $root->id, 3, 3),
        );
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function workflow(): array
    {
        $user = User::factory()->create();

        $workflow = WorkflowModel::create([
            'user_id' => $user->id,
            'name' => 'claim-race-' . uniqid(),
            'status' => WorkflowStatus::Active->value,
        ]);

        return [(int) $workflow->id, (int) $user->id];
    }

    private function failedRoot(int $workflowId, int $userId, string $key, int $attempts): ExecutionModel
    {
        // created_at / updated_at are not fillable; forceFill so the recovery
        // command's "updated_at < now - grace" filter actually matches.
        $execution = (new ExecutionModel)->forceFill([
            'workflow_id' => $workflowId,
            'user_id' => $userId,
            'status' => 'failed',
            'trigger_source' => 'poll',
            'trigger_payload' => [],
            'workflow_snapshot' => ['workflow' => [], 'trigger' => null, 'steps' => []],
            'idempotency_key' => $key,
            'error_message' => 'transient',
            'retry_attempts' => $attempts,
            'created_at' => now()->subMinutes(30),
            'updated_at' => now()->subMinutes(30),
        ]);
        $execution->save();

        return $execution;
    }

    private function child(
        int $workflowId,
        int $userId,
        string $key,
        string $status,
        int $retryOfId,
    ): ExecutionModel {
        $execution = new ExecutionModel;
        $execution->workflow_id = $workflowId;
        $execution->user_id = $userId;
        $execution->status = $status;
        $execution->trigger_source = 'poll';
        $execution->trigger_payload = [];
        $execution->workflow_snapshot = ['workflow' => [], 'trigger' => null, 'steps' => []];
        $execution->idempotency_key = $key;
        $execution->retry_of_id = $retryOfId;
        $execution->save();

        return $execution;
    }
}
