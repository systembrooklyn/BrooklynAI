<?php

namespace Tests\Feature\Connections;

use App\Models\User;
use App\Modules\Connections\Core\Entities\Connection;
use App\Modules\Connections\Core\Exceptions\GoogleCredentialsUnavailableException;
use App\Modules\Connections\Core\Repositories\ConnectionRepository;
use App\Modules\Connections\Core\ValueObjects\ConnectionCredentials;
use App\Modules\Connections\Core\ValueObjects\ConnectionStatus;
use App\Modules\Connections\Infrastructure\Google\GoogleCredentialResolver;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class GoogleCredentialResolverErrorClassificationTest extends TestCase
{
    use RefreshDatabase;

    private ConnectionRepository $connections;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connections = $this->app->make(ConnectionRepository::class);
    }

    public function test_no_legacy_tokens_returns_no_credentials_error(): void
    {
        $user = User::factory()->create([
            'google_access_token' => null,
            'google_refresh_token' => null,
            'google_token_expires_at' => null,
        ]);

        $resolver = $this->makeResolverReturning(['access_token' => 'never-used']);

        try {
            $resolver->resolve((int) $user->id, null);
            $this->fail('Expected GoogleCredentialsUnavailableException');
        } catch (GoogleCredentialsUnavailableException $e) {
            $this->assertSame(
                GoogleCredentialsUnavailableException::ERROR_NO_CREDENTIALS,
                $e->errorCode(),
            );
        }
    }

    public function test_invalid_grant_returns_reauth_required(): void
    {
        $user = User::factory()->create([
            'google_access_token' => 'expired-token',
            'google_refresh_token' => 'refresh-token',
            'google_token_expires_at' => now()->subHour(),
        ]);

        $resolver = $this->makeResolverReturning([
            'error' => 'invalid_grant',
            'error_description' => 'Token has been expired or revoked.',
        ]);

        try {
            $resolver->resolve((int) $user->id, null);
            $this->fail('Expected GoogleCredentialsUnavailableException');
        } catch (GoogleCredentialsUnavailableException $e) {
            $this->assertSame(
                GoogleCredentialsUnavailableException::ERROR_REAUTH_REQUIRED,
                $e->errorCode(),
            );
        }
    }

    public function test_invalid_client_returns_configuration_error(): void
    {
        $user = User::factory()->create([
            'google_access_token' => 'expired-token',
            'google_refresh_token' => 'refresh-token',
            'google_token_expires_at' => now()->subHour(),
        ]);

        $resolver = $this->makeResolverReturning([
            'error' => 'invalid_client',
            'error_description' => 'Unauthorized',
        ]);

        try {
            $resolver->resolve((int) $user->id, null);
            $this->fail('Expected GoogleCredentialsUnavailableException');
        } catch (GoogleCredentialsUnavailableException $e) {
            $this->assertSame(
                GoogleCredentialsUnavailableException::ERROR_CONFIGURATION,
                $e->errorCode(),
            );
        }
    }

    public function test_network_failure_returns_transient(): void
    {
        $user = User::factory()->create([
            'google_access_token' => 'expired-token',
            'google_refresh_token' => 'refresh-token',
            'google_token_expires_at' => now()->subHour(),
        ]);

        $resolver = $this->makeResolverThatThrows(new \RuntimeException('network unreachable'));

        try {
            $resolver->resolve((int) $user->id, null);
            $this->fail('Expected GoogleCredentialsUnavailableException');
        } catch (GoogleCredentialsUnavailableException $e) {
            $this->assertSame(
                GoogleCredentialsUnavailableException::ERROR_TRANSIENT,
                $e->errorCode(),
            );
        }
    }

    public function test_successful_refresh_returns_credentials_and_persists_legacy_tokens(): void
    {
        $user = User::factory()->create([
            'google_access_token' => 'expired-token',
            'google_refresh_token' => 'refresh-token',
            'google_token_expires_at' => now()->subHour(),
        ]);

        $resolver = $this->makeResolverReturning([
            'access_token' => 'fresh-access-token',
            'expires_in' => 3600,
        ]);

        $resolved = $resolver->resolve((int) $user->id, null);

        $this->assertSame('fresh-access-token', $resolved->accessToken);
        $this->assertSame('refresh-token', $resolved->refreshToken);
        $this->assertNotNull($resolved->expiresAt);

        $user->refresh();
        $this->assertSame('fresh-access-token', $user->google_access_token);
        $this->assertNotNull($user->google_token_expires_at);
    }

    public function test_connection_path_invalid_grant_returns_reauth_required(): void
    {
        $user = User::factory()->create();

        $connection = $this->connections->save(new Connection(
            id: null,
            userId: (int) $user->id,
            provider: 'google',
            externalAccountId: 'sub-123',
            email: 'a@example.com',
            displayName: 'Test',
            credentials: new ConnectionCredentials(
                accessToken: 'expired-token',
                refreshToken: 'valid-refresh',
                expiresAt: new DateTimeImmutable('-1 hour'),
            ),
            scopes: ['https://www.googleapis.com/auth/drive.file'],
            status: ConnectionStatus::Active,
            createdAt: new DateTimeImmutable,
            updatedAt: new DateTimeImmutable,
        ));

        $resolver = $this->makeResolverReturning([
            'error' => 'invalid_grant',
        ]);

        try {
            $resolver->resolve((int) $user->id, (int) $connection->id);
            $this->fail('Expected GoogleCredentialsUnavailableException');
        } catch (GoogleCredentialsUnavailableException $e) {
            $this->assertSame(
                GoogleCredentialsUnavailableException::ERROR_REAUTH_REQUIRED,
                $e->errorCode(),
            );
        }
    }

    private function makeResolverReturning(array $response): GoogleCredentialResolver
    {
        return new class($this->connections, $response) extends GoogleCredentialResolver {
            public function __construct(
                ConnectionRepository $connections,
                private readonly array $response,
            ) {
                parent::__construct($connections);
            }

            protected function refreshWithGoogle(string $refreshToken): array
            {
                return $this->response;
            }
        };
    }

    private function makeResolverThatThrows(\Throwable $throw): GoogleCredentialResolver
    {
        return new class($this->connections, $throw) extends GoogleCredentialResolver {
            public function __construct(
                ConnectionRepository $connections,
                private readonly \Throwable $throw,
            ) {
                parent::__construct($connections);
            }

            protected function refreshWithGoogle(string $refreshToken): array
            {
                throw $this->throw;
            }
        };
    }
}
