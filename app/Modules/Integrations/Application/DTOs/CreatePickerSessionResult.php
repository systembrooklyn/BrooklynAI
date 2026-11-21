<?php

namespace App\Modules\Integrations\Application\DTOs;

use DateTimeImmutable;

final class CreatePickerSessionResult
{
    public function __construct(
        public readonly string $pickerUrl,
        public readonly DateTimeImmutable $expiresAt,
    ) {}
}
