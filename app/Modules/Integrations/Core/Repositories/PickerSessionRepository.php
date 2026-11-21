<?php

namespace App\Modules\Integrations\Core\Repositories;

use App\Modules\Integrations\Core\Entities\PickerSession;
use DateTimeImmutable;

interface PickerSessionRepository
{
    public function save(PickerSession $session): PickerSession;

    public function findByNonceHash(string $nonceHash): ?PickerSession;

    /**
     * Atomically set consumed_at only if it is currently null and the row
     * has not expired. Returns true if the row was updated by this call.
     */
    public function markConsumedIfNotYet(int $sessionId, DateTimeImmutable $now): bool;
}
