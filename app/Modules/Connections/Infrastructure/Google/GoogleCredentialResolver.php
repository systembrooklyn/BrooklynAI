<?php

namespace App\Modules\Connections\Infrastructure\Google;

use App\Models\User;
use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Connections\Core\Entities\Connection;
use App\Modules\Connections\Core\Exceptions\ConnectionNotFoundException;
use App\Modules\Connections\Core\Exceptions\GoogleCredentialsUnavailableException;
use App\Modules\Connections\Core\Repositories\ConnectionRepository;
use App\Modules\Connections\Core\ValueObjects\ConnectionCredentials;
use App\Modules\Connections\Core\ValueObjects\ConnectionStatus;
use App\Modules\Connections\Core\ValueObjects\ResolvedGoogleCredentials;
use DateTimeImmutable;
use DateTimeInterface;
use Google\Client as GoogleClient;
use Illuminate\Support\Facades\Log;
use Throwable;

class GoogleCredentialResolver implements GoogleCredentialsResolver
{
    /**
     * Credentials resolved during this request/job, keyed by
     * "userId:connectionId". A workflow execution resolves the same
     * connection once per step handler; memoizing avoids repeating
     * the same connection query (and token decryption) per step.
     * Safe because this resolver is bound as a scoped service:
     * Laravel discards scoped instances between requests and queue
     * jobs, so a memo can never leak across users or survive a
     * reconnect. A refresh updates the memo with the new token.
     *
     * @var array<string, ResolvedGoogleCredentials>
     */
    private array $resolved = [];

    public function __construct(
        private readonly ConnectionRepository $connections,
    ) {}

    public function resolve(int $userId, ?int $connectionId = null): ResolvedGoogleCredentials
    {
        $key = $userId.':'.($connectionId ?? 0);

        if (isset($this->resolved[$key])) {
            return $this->resolved[$key];
        }

        $credentials = $connectionId === null
            ? $this->resolveFromLegacyUser($userId)
            : $this->resolveFromConnection($userId, $connectionId);

        return $this->resolved[$key] = $credentials;
    }

    private function resolveFromLegacyUser(int $userId): ResolvedGoogleCredentials
    {
        $user = User::query()->find($userId);

        if ($user === null) {
            throw GoogleCredentialsUnavailableException::forLegacyUser($userId);
        }

        $accessToken = $this->normalizeToken($user->google_access_token);
        $refreshToken = $this->normalizeToken($user->google_refresh_token);
        $expiresAt = $this->normalizeExpiresAt($user->google_token_expires_at);

        if ($accessToken === null && $refreshToken === null) {
            throw GoogleCredentialsUnavailableException::forLegacyUser($userId);
        }

        if (! $this->needsRefresh($accessToken, $expiresAt)) {
            return new ResolvedGoogleCredentials(
                accessToken: $accessToken,
                refreshToken: $refreshToken,
                expiresAt: $expiresAt,
            );
        }

        if ($refreshToken === null) {
            throw GoogleCredentialsUnavailableException::refreshFailed($userId, null);
        }

        $newToken = $this->exchangeRefreshToken($refreshToken, $userId, null);
        $newExpiresAt = $this->expiresAtFromTokenResponse($newToken);

        $user->update([
            'google_access_token' => $newToken['access_token'],
            'google_token_expires_at' => $newExpiresAt,
        ]);

        return new ResolvedGoogleCredentials(
            accessToken: (string) $newToken['access_token'],
            refreshToken: $refreshToken,
            expiresAt: $newExpiresAt,
        );
    }

    private function resolveFromConnection(int $userId, int $connectionId): ResolvedGoogleCredentials
    {
        $connection = $this->connections->findForUser($userId, $connectionId);

        if ($connection === null) {
            throw ConnectionNotFoundException::forUser($userId, $connectionId);
        }

        $accessToken = $this->normalizeToken($connection->credentials->accessToken);
        $refreshToken = $this->normalizeToken($connection->credentials->refreshToken);
        $expiresAt = $connection->credentials->expiresAt;

        if ($accessToken === null && $refreshToken === null) {
            throw GoogleCredentialsUnavailableException::forConnection($userId, $connectionId);
        }

        if (! $this->needsRefresh($accessToken, $expiresAt)) {
            return new ResolvedGoogleCredentials(
                accessToken: $accessToken,
                refreshToken: $refreshToken,
                expiresAt: $expiresAt,
            );
        }

        if ($refreshToken === null) {
            Log::warning('Google token refresh skipped: connection has no refresh token', [
                'user_id' => $userId,
                'connection_id' => $connectionId,
            ]);

            throw GoogleCredentialsUnavailableException::refreshFailed($userId, $connectionId);
        }

        try {
            $newToken = $this->exchangeRefreshToken($refreshToken, $userId, $connectionId);
        } catch (GoogleCredentialsUnavailableException $e) {
            // Google said invalid_grant: the refresh token is revoked or
            // expired. Persist that fact so GET /api/connections lists
            // the connection as needs_reauth instead of forever active —
            // the stored status is the frontend's revocation signal.
            // The original exception still propagates: the caller must
            // treat this use as failed and send the user to reconnect.
            if ($e->errorCode() === GoogleCredentialsUnavailableException::ERROR_REAUTH_REQUIRED
                && $connection->status !== ConnectionStatus::NeedsReauth
            ) {
                // Bookkeeping only: a failure to persist the status
                // must not mask the original reauth error.
                try {
                    $this->connections->save(new Connection(
                        id: $connection->id,
                        userId: $connection->userId,
                        provider: $connection->provider,
                        externalAccountId: $connection->externalAccountId,
                        email: $connection->email,
                        displayName: $connection->displayName,
                        credentials: $connection->credentials,
                        scopes: $connection->scopes,
                        status: ConnectionStatus::NeedsReauth,
                        createdAt: $connection->createdAt,
                        updatedAt: new DateTimeImmutable,
                    ));
                } catch (Throwable $saveError) {
                    Log::warning('Could not persist needs_reauth status for connection', [
                        'user_id' => $userId,
                        'connection_id' => $connectionId,
                        'error' => $saveError->getMessage(),
                    ]);
                }
            }

            throw $e;
        }

        $newExpiresAt = $this->expiresAtFromTokenResponse($newToken);

        $updated = new Connection(
            id: $connection->id,
            userId: $connection->userId,
            provider: $connection->provider,
            externalAccountId: $connection->externalAccountId,
            email: $connection->email,
            displayName: $connection->displayName,
            credentials: new ConnectionCredentials(
                accessToken: (string) $newToken['access_token'],
                refreshToken: $refreshToken,
                expiresAt: $newExpiresAt,
            ),
            scopes: $connection->scopes,
            // A refresh that succeeds proves the connection works again:
            // clear a previously recorded needs_reauth/error status.
            status: $connection->status === ConnectionStatus::Active
                ? $connection->status
                : ConnectionStatus::Active,
            createdAt: $connection->createdAt,
            updatedAt: new DateTimeImmutable,
        );

        $this->connections->save($updated);

        return new ResolvedGoogleCredentials(
            accessToken: (string) $newToken['access_token'],
            refreshToken: $refreshToken,
            expiresAt: $newExpiresAt,
        );
    }

    private function needsRefresh(?string $accessToken, ?DateTimeImmutable $expiresAt): bool
    {
        if ($accessToken === null) {
            return true;
        }

        if ($expiresAt === null) {
            return false;
        }

        // Refresh slightly before expiry so a token cannot expire
        // in the middle of a Google API call.
        return $expiresAt <= (new DateTimeImmutable)->modify('+60 seconds');
    }

    /**
     * @return array{access_token: string, expires_in?: int, refresh_token?: string}
     */
    private function exchangeRefreshToken(string $refreshToken, int $userId, ?int $connectionId): array
    {
        try {
            $response = $this->refreshWithGoogle($refreshToken);
        } catch (Throwable $e) {
            Log::error('Google token refresh failed', [
                'user_id' => $userId,
                'connection_id' => $connectionId,
                'error' => $e->getMessage(),
            ]);

            throw GoogleCredentialsUnavailableException::refreshFailed($userId, $connectionId, $e);
        }

        // Structured OAuth error classification.
        // Google's token endpoint returns ['error' => '...', 'error_description' => '...']
        // on refresh failures, NOT an exception. Do not classify by message string.
        $oauthError = is_array($response) && is_string($response['error'] ?? null)
            ? $response['error']
            : null;

        if ($oauthError === 'invalid_grant') {
            // Refresh token revoked, expired, or issued to a different client.
            // Terminal for the user; requires reauthorization.
            Log::warning('Google token refresh requires reauthorization', [
                'user_id' => $userId,
                'connection_id' => $connectionId,
            ]);

            throw GoogleCredentialsUnavailableException::reauthRequired($userId, $connectionId);
        }

        if ($oauthError === 'invalid_client' || $oauthError === 'unauthorized_client') {
            // Client ID / secret mismatch. Server configuration issue, not a user issue.
            Log::error('Google OAuth client configuration is invalid', [
                'user_id' => $userId,
                'connection_id' => $connectionId,
            ]);

            throw GoogleCredentialsUnavailableException::configurationError($userId, $connectionId);
        }

        if (! isset($response['access_token']) || ! is_string($response['access_token']) || $response['access_token'] === '') {
            Log::error('Google token refresh returned no access_token', [
                'user_id' => $userId,
                'connection_id' => $connectionId,
                'oauth_error' => $oauthError,
                'oauth_error_description' => is_array($response) && is_string($response['error_description'] ?? null)
                    ? $response['error_description']
                    : null,
            ]);

            throw GoogleCredentialsUnavailableException::refreshFailed($userId, $connectionId);
        }

        return $response;
    }

    protected function refreshWithGoogle(string $refreshToken): array
    {
        $client = new GoogleClient;
        // Change from env() to config()
        $client->setClientId((string) config('services.google.client_id'));
        $client->setClientSecret((string) config('services.google.client_secret'));
        $client->setAccessType('offline');

        $response = $client->fetchAccessTokenWithRefreshToken($refreshToken);

        return is_array($response) ? $response : [];
    }

    /**
     * @param  array{access_token: string, expires_in?: int}  $token
     */
    private function expiresAtFromTokenResponse(array $token): DateTimeImmutable
    {
        $expiresIn = (int) ($token['expires_in'] ?? 3600);

        return (new DateTimeImmutable)->modify('+' . $expiresIn . ' seconds');
    }

    private function normalizeToken(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        return $value;
    }

    private function normalizeExpiresAt(mixed $value): ?DateTimeImmutable
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof DateTimeImmutable) {
            return $value;
        }

        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value);
        }

        if (is_string($value) && $value !== '') {
            try {
                return new DateTimeImmutable($value);
            } catch (Throwable) {
                return null;
            }
        }

        return null;
    }
}
