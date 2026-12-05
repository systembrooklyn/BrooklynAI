<?php

namespace App\Modules\Execution\Application\DTOs;

/**
 * Result of a test-run preview: the payload that would be used and,
 * per step, the config resolved against it (without invoking any
 * handler), plus warnings for values that would fail or come out
 * empty at run time.
 */
final class TestRunPreview
{
    /**
     * @param  array<int, array<string, mixed>>  $steps
     * @param  array<int, array<string, mixed>>  $warnings
     */
    public function __construct(
        public readonly TestPayload $testPayload,
        public readonly array $steps,
        public readonly array $warnings,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'mode' => $this->testPayload->source,
            'payload' => $this->testPayload->payload,
            'payload_source' => $this->testPayload->sourceDetail,
            'steps' => $this->steps,
            'warnings' => $this->warnings,
        ];
    }
}
