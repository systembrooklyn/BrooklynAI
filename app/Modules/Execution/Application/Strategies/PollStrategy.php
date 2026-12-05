<?php

namespace App\Modules\Execution\Application\Strategies;

use App\Modules\Automation\Core\Entities\Workflow;
use App\Modules\Automation\Core\Entities\WorkflowTrigger;
use App\Modules\Execution\Application\Contracts\TriggerStrategy;
use App\Modules\Execution\Application\DTOs\StrategyResult;
use DateTimeImmutable;

final class PollStrategy implements TriggerStrategy
{
    public function __construct(
        private readonly GoogleDriveChangePollStrategy $drive,
        private readonly GoogleSheetsPollStrategy $sheets,
        private readonly GoogleFormsResponsePollStrategy $forms,
    ) {}

    public function strategyKey(): string
    {
        return 'poll';
    }

    public function process(
        Workflow $workflow,
        WorkflowTrigger $trigger,
        DateTimeImmutable $now,
    ): StrategyResult {
        return match ($trigger->integrationKey) {
            'google.drive' => $this->drive->process($workflow, $trigger, $now),
            'google.sheets' => $this->sheets->process($workflow, $trigger, $now),
            'google.forms' => $this->forms->process($workflow, $trigger, $now),
            default => StrategyResult::skipped('unsupported_poll_integration'),
        };
    }
}
