<?php

namespace App\Modules\Execution\Application\DTOs;

/**
 * A trigger payload prepared for a test run, plus where it came from
 * so the UI can explain it ("Latest form response from 14:33",
 * "Sample data", "Custom payload").
 */
final class TestPayload
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly array $payload,
        public readonly string $source,
        public readonly ?string $sourceDetail = null,
    ) {}
}
