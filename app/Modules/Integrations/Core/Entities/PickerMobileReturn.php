<?php

namespace App\Modules\Integrations\Core\Entities;

use DateTimeImmutable;

final class PickerMobileReturn
{
    public const TTL_SECONDS = 60;

    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAILED = 'failed';

    public function __construct(
        public readonly ?int $id,
        public readonly int $userId,
        public readonly string $tokenHash,
        public readonly string $status,
        public readonly ?int $pickerTicketId,
        public readonly ?string $rawTicket,
        public readonly ?string $errorCode,
        public readonly DateTimeImmutable $expiresAt,
        public readonly ?DateTimeImmutable $consumedAt,
    ) {}

    public static function newRawToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Success variant: a picker ticket exists and its raw value must travel
     * to the return page so it can be embedded in the deep link.
     */
    public static function forSuccess(
        int $userId,
        int $pickerTicketId,
        string $rawTicket,
        string $rawReturnToken,
        DateTimeImmutable $now,
    ): self {
        return new self(
            id: null,
            userId: $userId,
            tokenHash: hash('sha256', $rawReturnToken),
            status: self::STATUS_SUCCESS,
            pickerTicketId: $pickerTicketId,
            rawTicket: $rawTicket,
            errorCode: null,
            expiresAt: $now->modify('+' . self::TTL_SECONDS . ' seconds'),
            consumedAt: null,
        );
    }

    /**
     * Failure variant: no ticket; only an error code travels to the app.
     */
    public static function forFailure(
        int $userId,
        string $errorCode,
        string $rawReturnToken,
        DateTimeImmutable $now,
    ): self {
        return new self(
            id: null,
            userId: $userId,
            tokenHash: hash('sha256', $rawReturnToken),
            status: self::STATUS_FAILED,
            pickerTicketId: null,
            rawTicket: null,
            errorCode: $errorCode,
            expiresAt: $now->modify('+' . self::TTL_SECONDS . ' seconds'),
            consumedAt: null,
        );
    }

    public function isExpired(DateTimeImmutable $now): bool
    {
        return $this->expiresAt <= $now;
    }

    public function isConsumed(): bool
    {
        return $this->consumedAt !== null;
    }

    public function isSuccess(): bool
    {
        return $this->status === self::STATUS_SUCCESS;
    }
}
