<?php

namespace App\Modules\Connections\Application\DTOs;

use App\Modules\Connections\Core\Entities\Connection;
use App\Modules\Connections\Core\ValueObjects\ConnectionStatus;
use DateTimeInterface;

final class ConnectionData
{
    /**
     * @param  array<int, string>  $scopes
     * @param  array<int, string>  $capabilities
     */
    public function __construct(
        public readonly int $id,
        public readonly string $provider,
        public readonly string $externalAccountId,
        public readonly ?string $email,
        public readonly ?string $displayName,
        public readonly array $scopes,
        public readonly string $status,
        public readonly string $createdAt,
        public readonly string $updatedAt,
        public readonly array $capabilities,
        public readonly bool $hasRefreshToken,
        public readonly ?string $tokenExpiresAt,
        public readonly bool $needsReauth,
        public readonly bool $incomplete,
    ) {}

    /**
     * @param  array<int, string>  $capabilities Capabilities derived from
     * the granted scopes by the caller (CapabilityScopeMap), never
     * stored: drive.file authorises drive, sheets and forms, so one
     * connection normally lists several capabilities. The DTO takes
     * them as an argument so it never touches the container.
     */
    public static function fromEntity(Connection $connection, array $capabilities): self
    {
        $hasRefreshToken = $connection->credentials->refreshToken !== null
            && $connection->credentials->refreshToken !== '';

        $expiresAt = $connection->credentials->expiresAt;

        // A connection needs re-authorisation when the backend has
        // recorded it as such, or when it can never refresh: an access
        // token that expires with no refresh token behind it is a dead
        // connection, even while its stored status still says active.
        // An expired access token WITH a refresh token is NOT a problem:
        // GoogleCredentialResolver refreshes it transparently on use.
        $needsReauth = $connection->status !== ConnectionStatus::Active
            || ! $hasRefreshToken;

        return new self(
            id: (int) $connection->id,
            provider: $connection->provider,
            externalAccountId: $connection->externalAccountId,
            email: $connection->email,
            displayName: $connection->displayName,
            scopes: $connection->scopes,
            status: $connection->status->value,
            createdAt: $connection->createdAt->format(DateTimeInterface::ATOM),
            updatedAt: $connection->updatedAt->format(DateTimeInterface::ATOM),
            capabilities: $capabilities,
            hasRefreshToken: $hasRefreshToken,
            tokenExpiresAt: $expiresAt?->format(DateTimeInterface::ATOM),
            needsReauth: $needsReauth,
            incomplete: ! $hasRefreshToken,
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'provider' => $this->provider,
            'external_account_id' => $this->externalAccountId,
            'email' => $this->email,
            'display_name' => $this->displayName,
            'scopes' => $this->scopes,
            'status' => $this->status,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'capabilities' => $this->capabilities,
            'has_refresh_token' => $this->hasRefreshToken,
            'token_expires_at' => $this->tokenExpiresAt,
            'needs_reauth' => $this->needsReauth,
            'incomplete' => $this->incomplete,
        ];
    }
}
