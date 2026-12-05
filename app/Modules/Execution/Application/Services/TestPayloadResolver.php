<?php

namespace App\Modules\Execution\Application\Services;

use App\Modules\Automation\Core\Entities\WorkflowTrigger;
use App\Modules\Execution\Application\Contracts\TestPayloadProvider;
use App\Modules\Execution\Application\DTOs\TestPayload;
use App\Modules\Execution\Application\TestPayload\DriveLatestTestPayloadProvider;
use App\Modules\Execution\Application\TestPayload\FormsLatestTestPayloadProvider;
use App\Modules\Execution\Application\TestPayload\SampleTestPayloadProvider;
use App\Modules\Execution\Application\TestPayload\ScheduleTestPayloadProvider;
use App\Modules\Execution\Application\TestPayload\SheetsLatestTestPayloadProvider;
use App\Modules\Execution\Core\Exceptions\TestDataUnavailableException;

/**
 * Resolves a test-run trigger payload by mode:
 *  - latest: newest real event via the matching provider
 *  - sample: generated from the trigger output shape
 *  - custom: caller-provided payload, used as-is
 */
final class TestPayloadResolver
{
    public const MODE_LATEST = 'latest';
    public const MODE_SAMPLE = 'sample';
    public const MODE_CUSTOM = 'custom';

    /** @var array<int, TestPayloadProvider> */
    private readonly array $latestProviders;

    public function __construct(
        FormsLatestTestPayloadProvider $forms,
        SheetsLatestTestPayloadProvider $sheets,
        DriveLatestTestPayloadProvider $drive,
        ScheduleTestPayloadProvider $schedule,
        private readonly SampleTestPayloadProvider $sampleProvider,
    ) {
        $this->latestProviders = [$forms, $sheets, $drive, $schedule];
    }

    /**
     * @param  array<string, mixed>|null  $customPayload
     */
    public function resolve(
        int $userId,
        int $workflowId,
        WorkflowTrigger $trigger,
        string $mode,
        ?array $customPayload,
    ): TestPayload {
        return match ($mode) {
            self::MODE_CUSTOM => new TestPayload(
                payload: $customPayload ?? [],
                source: 'custom',
                sourceDetail: 'Custom payload provided by the user',
            ),
            self::MODE_SAMPLE => $this->sampleProvider->sample($userId, $workflowId, $trigger),
            default => $this->latest($userId, $trigger),
        };
    }

    private function latest(int $userId, WorkflowTrigger $trigger): TestPayload
    {
        foreach ($this->latestProviders as $provider) {
            if ($provider->supports($trigger)) {
                return $provider->latest($userId, $trigger);
            }
        }

        throw TestDataUnavailableException::unsupported($trigger->integrationKey, $trigger->triggerKey);
    }
}
