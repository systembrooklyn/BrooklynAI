<?php

namespace App\Modules\Integrations\Application\Actions;

use App\Modules\Integrations\Application\DTOs\CreatePickerTicketResult;
use App\Modules\Integrations\Core\Entities\PickerTicket;
use App\Modules\Integrations\Core\Exceptions\PickerException;
use App\Modules\Integrations\Core\Repositories\PickerTicketRepository;
use App\Modules\Integrations\Core\ValueObjects\PickerResourceType;
use DateTimeImmutable;

/**
 * Creates a short-lived one-time picker ticket from file metadata.
 *
 * CONTRACT — the caller MUST verify the selected file through the user's
 * persistent Google Drive connection BEFORE invoking this action. The
 * values ($fileId, $name, $mimeType, $webViewLink) are expected to be the
 * Drive API response fields returned by GoogleDriveClient::getFile(), not
 * anything supplied directly by a frontend or Picker JS callback.
 *
 * This action cannot independently verify that assertion — the Drive
 * credentials are not available in the application service layer — so the
 * guarantee is architectural, enforced by the caller being the only
 * intended producer. Any future caller that accepts frontend-supplied
 * metadata without prior verification violates this contract.
 *
 * Ticket creation is a single INSERT. No transaction is required.
 */
final class CreatePickerTicketAction
{
    public function __construct(
        private readonly PickerTicketRepository $tickets,
    ) {}

    public function execute(
        int $userId,
        string $fileId,
        ?string $name,
        ?string $mimeType,
        ?string $webViewLink,
        DateTimeImmutable $now,
        string $resourceType = PickerResourceType::DEFAULT,
    ): CreatePickerTicketResult {
        if ($userId <= 0) {
            throw PickerException::invalidFileMetadata('user_id');
        }

        if ($fileId === '') {
            throw PickerException::invalidFileMetadata('file_id');
        }

        if (! PickerResourceType::isValid($resourceType)) {
            throw PickerException::invalidResourceType($resourceType);
        }

        $rawTicket = PickerTicket::newRawTicket();
        $ticket = PickerTicket::generate(
            userId: $userId,
            fileId: $fileId,
            name: $name,
            mimeType: $mimeType,
            webViewLink: $webViewLink,
            rawTicket: $rawTicket,
            now: $now,
            resourceType: $resourceType,
        );

        $saved = $this->tickets->save($ticket);

        return new CreatePickerTicketResult(
            ticket: $saved,
            rawTicket: $rawTicket,
        );
    }
}

