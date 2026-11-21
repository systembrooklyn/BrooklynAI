<?php

namespace App\Modules\Integrations\Core\Repositories;

use App\Modules\Integrations\Core\Entities\PickerTicket;
use DateTimeImmutable;

interface PickerTicketRepository
{
    public function save(PickerTicket $ticket): PickerTicket;

    public function findByTicketHash(string $ticketHash): ?PickerTicket;

    /**
     * Atomically set consumed_at only if the row belongs to $userId, is not
     * already consumed, and has not expired. Returns true if the row was
     * updated by this call.
     */
    public function markConsumedIfNotYet(int $ticketId, int $userId, DateTimeImmutable $now): bool;
}
