<?php

namespace App\Modules\Integrations\Application\Actions;

use App\Modules\Integrations\Core\Entities\PickerSession;
use App\Modules\Integrations\Core\Exceptions\PickerException;
use App\Modules\Integrations\Core\Repositories\PickerSessionRepository;
use DateTimeImmutable;

/**
 * Validates and consumes a picker session by its raw nonce.
 *
 * Two-step flow: pre-checks (not found / consumed / expired) give precise
 * error codes for logging and client messaging; the subsequent CAS is the
 * authoritative guard. If the CAS returns false, the row is re-read to
 * classify its CURRENT state — this action never reports `consumed` unless
 * the re-read confirms it.
 *
 * Concurrency: the CAS is a single `UPDATE` with a `consumed_at IS NULL
 * AND expires_at > :now` predicate and an `affected === 1` return. The
 * DBMS serialises concurrent UPDATEs against the same row, so at most one
 * caller wins. No outer transaction is required.
 */
final class ConsumePickerSessionAction
{
    public function __construct(
        private readonly PickerSessionRepository $sessions,
    ) {}

    public function execute(string $rawNonce, DateTimeImmutable $now): PickerSession
    {
        $nonceHash = hash('sha256', $rawNonce);
        $session = $this->sessions->findByNonceHash($nonceHash);

        if ($session === null) {
            throw PickerException::sessionNotFound();
        }

        if ($session->isConsumed()) {
            throw PickerException::sessionConsumed();
        }

        if ($session->isExpired($now)) {
            throw PickerException::sessionExpired();
        }

        if (! $this->sessions->markConsumedIfNotYet((int) $session->id, $now)) {
            $this->handleCasFailure($nonceHash, $now);
        }

        return $session;
    }

    /**
     * Re-reads the session after a failed CAS and throws the error matching
     * the CURRENT state. Never reports `consumed` unless the row is in fact
     * consumed on re-read.
     */
    private function handleCasFailure(string $nonceHash, DateTimeImmutable $now): never
    {
        $current = $this->sessions->findByNonceHash($nonceHash);

        if ($current === null) {
            throw PickerException::sessionNotFound();
        }

        if ($current->isConsumed()) {
            throw PickerException::sessionConsumed();
        }

        if ($current->isExpired($now)) {
            throw PickerException::sessionExpired();
        }

        throw PickerException::unexpectedConsumeState('picker session');
    }
}
