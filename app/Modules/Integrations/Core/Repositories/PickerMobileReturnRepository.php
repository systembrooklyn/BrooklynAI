<?php

namespace App\Modules\Integrations\Core\Repositories;

use App\Modules\Integrations\Core\Entities\PickerMobileReturn;
use DateTimeImmutable;

interface PickerMobileReturnRepository
{
    public function save(PickerMobileReturn $return): PickerMobileReturn;

    public function findByTokenHash(string $tokenHash): ?PickerMobileReturn;

    /**
     * Atomically set consumed_at only if it is currently null and the row
     * has not expired. Returns true if the row was updated by this call.
     */
    public function markConsumedIfNotYet(int $returnId, DateTimeImmutable $now): bool;
}
