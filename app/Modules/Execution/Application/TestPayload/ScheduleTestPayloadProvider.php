<?php

namespace App\Modules\Execution\Application\TestPayload;

use App\Modules\Automation\Core\Entities\WorkflowTrigger;
use App\Modules\Execution\Application\Contracts\TestPayloadProvider;
use App\Modules\Execution\Application\DTOs\TestPayload;

/**
 * Schedule triggers fire with an empty payload in production, so
 * their test payload is empty too — the test then proves the steps.
 */
final class ScheduleTestPayloadProvider implements TestPayloadProvider
{
    public function supports(WorkflowTrigger $trigger): bool
    {
        return $trigger->strategy === 'schedule';
    }

    public function latest(int $userId, WorkflowTrigger $trigger): TestPayload
    {
        return new TestPayload(
            payload: [],
            source: 'latest',
            sourceDetail: 'Schedule triggers carry no payload',
        );
    }
}
