<?php

namespace App\Modules\Integrations\Application\Actions;

use App\Modules\Integrations\Application\DTOs\CreateMobileReturnResult;
use App\Modules\Integrations\Core\Entities\PickerMobileReturn;
use App\Modules\Integrations\Core\Repositories\PickerMobileReturnRepository;
use DateTimeImmutable;

/**
 * Creates a mobile return record. Two variants:
 *
 *   - forSuccess(): records a reference to an already-created picker ticket
 *     AND the raw ticket value (encrypted at the model layer) so the return
 *     page can embed it in the deep link.
 *   - forFailure(): records only an error code; no ticket, no raw ticket.
 *
 * Raw return token is generated here and returned to the caller. Only its
 * SHA-256 hash is persisted (PickerMobileReturn::for*()).
 *
 * Single INSERT. No transaction required.
 */
final class CreateMobileReturnAction
{
    public function __construct(
        private readonly PickerMobileReturnRepository $returns,
    ) {}

    public function forSuccess(
        int $userId,
        int $pickerTicketId,
        string $rawTicket,
        DateTimeImmutable $now,
    ): CreateMobileReturnResult {
        if ($userId <= 0) {
            throw new \InvalidArgumentException('forSuccess requires a positive userId.');
        }
        if ($pickerTicketId <= 0) {
            throw new \InvalidArgumentException('forSuccess requires a positive pickerTicketId.');
        }
        if ($rawTicket === '') {
            throw new \InvalidArgumentException('forSuccess requires a non-empty rawTicket.');
        }

        $rawReturnToken = PickerMobileReturn::newRawToken();
        $return = PickerMobileReturn::forSuccess(
            userId: $userId,
            pickerTicketId: $pickerTicketId,
            rawTicket: $rawTicket,
            rawReturnToken: $rawReturnToken,
            now: $now,
        );

        $saved = $this->returns->save($return);

        return new CreateMobileReturnResult(
            return: $saved,
            rawReturnToken: $rawReturnToken,
        );
    }

    public function forFailure(
        int $userId,
        string $errorCode,
        DateTimeImmutable $now,
    ): CreateMobileReturnResult {
        if ($userId <= 0) {
            throw new \InvalidArgumentException('forFailure requires a positive userId.');
        }
        if ($errorCode === '') {
            throw new \InvalidArgumentException('forFailure requires a non-empty errorCode.');
        }

        $rawReturnToken = PickerMobileReturn::newRawToken();
        $return = PickerMobileReturn::forFailure(
            userId: $userId,
            errorCode: $errorCode,
            rawReturnToken: $rawReturnToken,
            now: $now,
        );

        $saved = $this->returns->save($return);

        return new CreateMobileReturnResult(
            return: $saved,
            rawReturnToken: $rawReturnToken,
        );
    }
}
