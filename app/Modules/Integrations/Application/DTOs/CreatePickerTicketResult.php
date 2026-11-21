<?php

namespace App\Modules\Integrations\Application\DTOs;

use App\Modules\Integrations\Core\Entities\PickerTicket;

final class CreatePickerTicketResult
{
    public function __construct(
        public readonly PickerTicket $ticket,
        public readonly string $rawTicket,
    ) {}
}
