<?php

namespace App\Modules\Integrations\Application\DTOs;

use App\Modules\Integrations\Core\Entities\PickerMobileReturn;

final class CreateMobileReturnResult
{
    public function __construct(
        public readonly PickerMobileReturn $return,
        public readonly string $rawReturnToken,
    ) {}
}
