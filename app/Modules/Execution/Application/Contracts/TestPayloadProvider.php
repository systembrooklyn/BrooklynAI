<?php

namespace App\Modules\Execution\Application\Contracts;

use App\Modules\Automation\Core\Entities\WorkflowTrigger;
use App\Modules\Execution\Application\DTOs\TestPayload;
use App\Modules\Execution\Core\Exceptions\TestDataUnavailableException;

/**
 * Supplies the LATEST real trigger payload for a test run, read-only:
 * implementations must never mutate trigger runtime state, poll
 * cursors, snapshots, or next_poll_at, so a test can never consume
 * or skip a real event.
 */
interface TestPayloadProvider
{
    public function supports(WorkflowTrigger $trigger): bool;

    /**
     * @throws TestDataUnavailableException when no real data exists yet
     */
    public function latest(int $userId, WorkflowTrigger $trigger): TestPayload;
}
