<?php

namespace App\Modules\Integrations\Core\Entities;

use DateTimeImmutable;

final class PickerSession
{
    public const TTL_SECONDS = 300;

    public const PLATFORM_WEB = 'web';
    public const PLATFORM_MOBILE = 'mobile';

    public function __construct(
        public readonly ?int $id,
        public readonly int $userId,
        public readonly string $nonceHash,
        public readonly string $platform,
        public readonly DateTimeImmutable $expiresAt,
        public readonly ?DateTimeImmutable $consumedAt,
    ) {}

    public static function newRawNonce(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function generate(
        int $userId,
        string $platform,
        string $rawNonce,
        DateTimeImmutable $now,
    ): self {
        return new self(
            id: null,
            userId: $userId,
            nonceHash: hash('sha256', $rawNonce),
            platform: $platform,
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

    public function isMobile(): bool
    {
        return $this->platform === self::PLATFORM_MOBILE;
    }

    public function isWeb(): bool
    {
        return $this->platform === self::PLATFORM_WEB;
    }
}
