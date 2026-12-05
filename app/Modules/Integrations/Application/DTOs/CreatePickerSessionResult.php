<?php

namespace App\Modules\Integrations\Application\DTOs;

use DateTimeImmutable;

final class CreatePickerSessionResult
{
    public function __construct(
        public readonly string $pickerUrl,
        public readonly DateTimeImmutable $expiresAt,
        public readonly string $resourceType = \App\Modules\Integrations\Core\ValueObjects\PickerResourceType::DEFAULT,
    ) {}
}
