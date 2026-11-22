<?php

namespace App\Modules\Integrations\Application\Actions;

use App\Modules\Integrations\Core\Entities\PickerMobileReturn;
use App\Modules\Integrations\Core\Exceptions\PickerException;
use App\Modules\Integrations\Core\Repositories\PickerMobileReturnRepository;
use DateTimeImmutable;

/**
 * Validates and consumes a mobile return record by its raw return token.
 *
 * RETURN-TOKEN SECURITY MODEL
 * ---------------------------
 * The return token is a short-lived (60 s) single-use bearer capability.
 * Possession of the token, for its TTL and before its single consumption,
 * is sufficient to retrieve the return record — and, if the record is a
 * success, the embedded picker ticket — by hitting the return-page
 * endpoint. The token therefore IS the credential for that window. It is
 * not derived from, nor does it stand in for, the user's Sanctum token;
 * the app must still present Sanctum to call /api/picker/redeem. But the
 * return page itself does not require Sanctum and grants access solely on
 * the return token.
 *
 * The controller serving the return page MUST, per the approved design:
 *   - send `Cache-Control: no-store`,
 *   - send `Referrer-Policy: no-referrer`,
 *   - load no third-party resources,
 *   - consume the token on first read (this action), so a second attempt
 *     renders a generic error page rather than the ticket again.
 *
 * The returned PickerMobileReturn exposes its `rawTicket` field (a secret)
 * on success, per the entity definition. Controllers must embed it only
 * inside the deep link and must not log or echo it.
 *
 * If the CAS returns false, the record is re-read to classify the CURRENT
 * state. This action never reports `consumed` unless the re-read confirms
 * it.
 */
final class ConsumeMobileReturnAction
{
    public function __construct(
        private readonly PickerMobileReturnRepository $returns,
    ) {}

    public function execute(
        string $rawReturnToken,
        DateTimeImmutable $now,
    ): PickerMobileReturn
    {
        $tokenHash = hash('sha256', $rawReturnToken);
        $return = $this->returns->findByTokenHash($tokenHash);

        if ($return === null) {
            throw PickerException::returnNotFound();
        }

        if ($return->isConsumed()) {
            throw PickerException::returnConsumed();
        }

        if ($return->isExpired($now)) {
            throw PickerException::returnExpired();
        }

        if (! $this->returns->markConsumedIfNotYet((int) $return->id, $now)) {
            $this->handleCasFailure($tokenHash, $now);
        }

        return $return;
    }

    /**
     * Re-reads the return record after a failed CAS and throws the error
     * matching the CURRENT state. Never reports `consumed` unless the row
     * is in fact consumed on re-read.
     */
    private function handleCasFailure(string $tokenHash, DateTimeImmutable $now): never
    {
        $current = $this->returns->findByTokenHash($tokenHash);

        if ($current === null) {
            throw PickerException::returnNotFound();
        }

        if ($current->isConsumed()) {
            throw PickerException::returnConsumed();
        }

        if ($current->isExpired($now)) {
            throw PickerException::returnExpired();
        }

        throw PickerException::unexpectedConsumeState('picker mobile return');
    }
}
