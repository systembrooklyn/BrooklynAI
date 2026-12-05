<?php

namespace App\Modules\Integrations\Core\Entities;

use App\Modules\Integrations\Core\ValueObjects\PickerResourceType;
use DateTimeImmutable;

final class PickerTicket
{
    public const TTL_SECONDS = 300;

    public function __construct(
        public readonly ?int $id,
        public readonly int $userId,
        public readonly string $ticketHash,
        public readonly string $fileId,
        public readonly ?string $name,
        public readonly ?string $mimeType,
        public readonly ?string $webViewLink,
        public readonly DateTimeImmutable $expiresAt,
        public readonly ?DateTimeImmutable $consumedAt,
        public readonly string $resourceType = PickerResourceType::DEFAULT,
    ) {}

    public static function newRawTicket(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function generate(
        int $userId,
        string $fileId,
        ?string $name,
        ?string $mimeType,
        ?string $webViewLink,
        string $rawTicket,
        DateTimeImmutable $now,
        string $resourceType = PickerResourceType::DEFAULT,
    ): self {
        return new self(
            id: null,
            userId: $userId,
            ticketHash: hash('sha256', $rawTicket),
            fileId: $fileId,
            name: $name,
            mimeType: $mimeType,
            webViewLink: $webViewLink,
            expiresAt: $now->modify('+' . self::TTL_SECONDS . ' seconds'),
            consumedAt: null,
            resourceType: $resourceType,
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
}

