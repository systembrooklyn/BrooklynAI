<?php

namespace App\Modules\Integrations\Application\Actions;

use App\Modules\Integrations\Core\Entities\PickerTicket;
use App\Modules\Integrations\Core\Exceptions\PickerException;
use App\Modules\Integrations\Core\Repositories\PickerTicketRepository;
use DateTimeImmutable;

/**
 * Redeems a picker ticket. Enforces three properties atomically:
 *   1. user ownership ($userId == $ticket->userId),
 *   2. non-consumed ($consumed_at IS NULL),
 *   3. non-expired ($expires_at > :now).
 *
 * The pre-checks produce precise error codes for logging. The subsequent
 * CAS is the authoritative guard — concurrent redeems of the same ticket
 * serialize on the row and exactly one wins, with `affected === 1`.
 *
 * If the CAS returns false, the ticket is re-read to classify the CURRENT
 * state. This action never reports `consumed` unless the re-read confirms
 * it. Ownership is checked before and after the CAS so a wrong-user attempt
 * consistently maps to `ticketNotOwned` (controllers map to 404, not 403).
 *
 * The returned PickerTicket carries the metadata that was recorded at
 * creation time from the persistent Drive connection's files.get response.
 */
final class RedeemPickerTicketAction
{
    public function __construct(
        private readonly PickerTicketRepository $tickets,
    ) {}

    public function execute(int $userId, string $rawTicket, DateTimeImmutable $now): PickerTicket
    {
        $ticketHash = hash('sha256', $rawTicket);
        $ticket = $this->tickets->findByTicketHash($ticketHash);

        if ($ticket === null) {
            throw PickerException::ticketNotFound();
        }

        if ($ticket->userId !== $userId) {
            throw PickerException::ticketNotOwned();
        }

        if ($ticket->isConsumed()) {
            throw PickerException::ticketConsumed();
        }

        if ($ticket->isExpired($now)) {
            throw PickerException::ticketExpired();
        }

        if (! $this->tickets->markConsumedIfNotYet((int) $ticket->id, $userId, $now)) {
            $this->handleCasFailure($ticketHash, $userId, $now);
        }

        return $ticket;
    }

    /**
     * Re-reads the ticket after a failed CAS and throws the error matching
     * the CURRENT state. Ownership is re-checked so a wrong-user attempt
     * that happened to race the CAS still maps to `ticketNotOwned` (404),
     * not `ticketConsumed`.
     */
    private function handleCasFailure(string $ticketHash, int $userId, DateTimeImmutable $now): never
    {
        $current = $this->tickets->findByTicketHash($ticketHash);

        if ($current === null) {
            throw PickerException::ticketNotFound();
        }

        if ($current->userId !== $userId) {
            throw PickerException::ticketNotOwned();
        }

        if ($current->isConsumed()) {
            throw PickerException::ticketConsumed();
        }

        if ($current->isExpired($now)) {
            throw PickerException::ticketExpired();
        }

        throw PickerException::unexpectedConsumeState('picker ticket');
    }
}
