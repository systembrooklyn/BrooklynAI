<?php

namespace App\Modules\Connections\Core\Exceptions;

use RuntimeException;
use Throwable;

final class GoogleCredentialsUnavailableException extends RuntimeException
{
    public const ERROR_REAUTH_REQUIRED = 'reauth_required';

    public const ERROR_CONFIGURATION = 'configuration';

    public const ERROR_TRANSIENT = 'transient';

    public const ERROR_NO_CREDENTIALS = 'no_credentials';

    private function __construct(
        string $message,
        private readonly string $errorCode,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    public static function forLegacyUser(int $userId): self
    {
        return new self(
            sprintf('No usable Google credentials for user %d.', $userId),
            self::ERROR_NO_CREDENTIALS,
        );
    }

    public static function forConnection(int $userId, int $connectionId): self
    {
        return new self(
            sprintf(
                'Connection %d for user %d has no usable Google credentials.',
                $connectionId,
                $userId,
            ),
            self::ERROR_NO_CREDENTIALS,
        );
    }

    public static function refreshFailed(
        int $userId,
        ?int $connectionId,
        ?Throwable $previous = null,
    ): self {
        $target = $connectionId === null
            ? sprintf('legacy user %d', $userId)
            : sprintf('connection %d (user %d)', $connectionId, $userId);

        return new self(
            sprintf('Google token refresh failed for %s.', $target),
            self::ERROR_TRANSIENT,
            $previous,
        );
    }

    public static function reauthRequired(int $userId, ?int $connectionId): self
    {
        $target = $connectionId === null
            ? sprintf('legacy user %d', $userId)
            : sprintf('connection %d (user %d)', $connectionId, $userId);

        return new self(
            sprintf('Google reauthorization is required for %s.', $target),
            self::ERROR_REAUTH_REQUIRED,
        );
    }

    public static function configurationError(int $userId, ?int $connectionId): self
    {
        $target = $connectionId === null
            ? sprintf('legacy user %d', $userId)
            : sprintf('connection %d (user %d)', $connectionId, $userId);

        return new self(
            sprintf('Google OAuth client configuration is invalid for %s.', $target),
            self::ERROR_CONFIGURATION,
        );
    }
}
