<?php

namespace App\Modules\Integrations\Application\Actions;

use App\Modules\Integrations\Core\Entities\PickerSession;
use App\Modules\Integrations\Core\Exceptions\PickerException;
use App\Modules\Integrations\Core\Repositories\PickerSessionRepository;
use DateTimeImmutable;

/**
 * Validates and consumes a picker session by its raw nonce.
 *
 * Two-step flow: pre-checks (not found / consumed / expired / wrong platform)
 * give precise error codes for logging and client messaging; the subsequent
 * CAS is the authoritative guard and itself enforces the expected platform.
 * If the CAS returns false, the row is re-read to classify its CURRENT
 * state — this action never reports `consumed` unless the re-read confirms it.
 *
 * Platform safety: the wrong-platform pre-check happens BEFORE the CAS so a
 * wrong-platform request cannot burn a legitimate nonce. The CAS additionally
 * filters on `platform = $expectedPlatform` as defense-in-depth.
 *
 * Concurrency: the CAS is a single `UPDATE` with a `platform =
 * :expectedPlatform AND consumed_at IS NULL AND expires_at > :now` predicate
 * and an `affected === 1` return. The DBMS serialises concurrent UPDATEs
 * against the same row, so at most one caller wins.
 */
final class ConsumePickerSessionAction
{
    public function __construct(
        private readonly PickerSessionRepository $sessions,
    ) {}

    public function execute(
        string $rawNonce,
        string $expectedPlatform,
        DateTimeImmutable $now,
    ): PickerSession {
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

        if ($session->platform !== $expectedPlatform) {
            throw PickerException::sessionWrongPlatform();
        }

        if (! $this->sessions->markConsumedIfNotYet((int) $session->id, $expectedPlatform, $now)) {
            $this->handleCasFailure($nonceHash, $expectedPlatform, $now);
        }

        return $session;
    }

    /**
     * Re-reads the session after a failed CAS and throws the error matching
     * the CURRENT state. Preserves the null / consumed / expired precedence;
     * the platform check is evaluated last so a CAS failure on an expired row
     * still reports `expired`, not `wrong platform`.
     */
    private function handleCasFailure(
        string $nonceHash,
        string $expectedPlatform,
        DateTimeImmutable $now,
    ): never {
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

        if ($current->platform !== $expectedPlatform) {
            throw PickerException::sessionWrongPlatform();
        }

        throw PickerException::unexpectedConsumeState('picker session');
    }
}
