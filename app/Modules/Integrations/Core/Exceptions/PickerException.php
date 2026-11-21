<?php

namespace App\Modules\Integrations\Core\Exceptions;

use RuntimeException;

final class PickerException extends RuntimeException
{
    private function __construct(
        string $message,
        private readonly string $errorCodeString,
    ) {
        parent::__construct($message);
    }

    /**
     * Stable machine-readable code for controllers to map into HTTP responses.
     */
    public function errorCode(): string
    {
        return $this->errorCodeString;
    }

    public static function sessionNotFound(): self
    {
        return new self('Picker session not found.', 'picker_session_not_found');
    }

    public static function sessionConsumed(): self
    {
        return new self('Picker session already consumed.', 'picker_session_consumed');
    }

    public static function sessionExpired(): self
    {
        return new self('Picker session expired.', 'picker_session_expired');
    }

    public static function ticketNotFound(): self
    {
        return new self('Picker ticket not found.', 'picker_ticket_not_found');
    }

    public static function ticketConsumed(): self
    {
        return new self('Picker ticket already consumed.', 'picker_ticket_consumed');
    }

    public static function ticketExpired(): self
    {
        return new self('Picker ticket expired.', 'picker_ticket_expired');
    }

    public static function ticketNotOwned(): self
    {
        return new self('Picker ticket belongs to another user.', 'picker_ticket_not_owned');
    }

    public static function returnNotFound(): self
    {
        return new self('Mobile return record not found.', 'picker_return_not_found');
    }

    public static function returnConsumed(): self
    {
        return new self('Mobile return record already consumed.', 'picker_return_consumed');
    }

    public static function returnExpired(): self
    {
        return new self('Mobile return record expired.', 'picker_return_expired');
    }

    public static function invalidPlatform(string $platform): self
    {
        return new self(
            sprintf('Unsupported picker platform "%s".', $platform),
            'picker_invalid_platform',
        );
    }

    /**
     * Raised when an atomic CAS consume returned false but a re-read shows
     * the row neither missing, nor consumed, nor expired. This is a safe
     * failure that deliberately does NOT report the resource as consumed,
     * because the re-read state does not justify that claim.
     */
    public static function unexpectedConsumeState(string $resource): self
    {
        return new self(
            sprintf('The %s could not be atomically consumed in its current state.', $resource),
            'picker_unexpected_state',
        );
    }

    public static function invalidFileMetadata(string $reason): self
    {
        return new self(
            sprintf('Invalid verified file metadata: %s.', $reason),
            'picker_invalid_file_metadata',
        );
    }
}
