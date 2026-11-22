<?php

namespace Tests\Feature\Integrations\Picker;

use App\Models\User;
use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Connections\Core\ValueObjects\ResolvedGoogleCredentials;
use App\Modules\Integrations\Core\Entities\PickerMobileReturn;
use App\Modules\Integrations\Core\Repositories\PickerMobileReturnRepository;
use App\Modules\Integrations\Infrastructure\Eloquent\PickerMobileReturnModel;
use App\Modules\Integrations\Infrastructure\Eloquent\PickerSessionModel;
use App\Modules\Integrations\Infrastructure\Google\Drive\GoogleDriveClient;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class PickerFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createValidSession(User $user, string $platform = 'mobile'): string
    {
        $rawState = 'raw_state_123_45678901234567890123'; // > 32 chars

        PickerSessionModel::create([
            'user_id' => $user->id,
            'nonce_hash' => hash('sha256', $rawState),
            'platform' => $platform,
            'expires_at' => now()->addMinutes(5),
        ]);

        return $rawState;
    }

    private function mockValidCredentials(): void
    {
        $this->mock(GoogleCredentialsResolver::class, function ($mock) {
            $mock->shouldReceive('resolve')->andReturn(
                new ResolvedGoogleCredentials('access', 'refresh', new DateTimeImmutable('+1 hour'))
            );
        });
    }

    public function test_mobile_callback_returns_410_and_creates_no_rows_for_invalid_state(): void
    {
        $response = $this->get('/api/picker/mobile/callback?state=invalid&code=123');

        $response->assertStatus(410);
        $this->assertDatabaseCount('picker_sessions', 0);
        $this->assertDatabaseCount('picker_tickets', 0);
        $this->assertDatabaseCount('picker_mobile_returns', 0);
    }

    public function test_mobile_callback_returns_failure_redirect_on_oauth_exchange_failure(): void
    {
        $user = User::factory()->create();
        $state = $this->createValidSession($user);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400),
        ]);

        $response = $this->get("/api/picker/mobile/callback?state={$state}&code=123&picked_file_ids=file_123");

        $response->assertRedirect();

        $this->assertDatabaseHas('picker_mobile_returns', [
            'user_id' => $user->id,
            'status' => 'failed',
            'error_code' => 'oauth_exchange_failed',
        ]);

        $this->assertDatabaseCount('picker_tickets', 0);
    }

    public function test_mobile_callback_handles_200_oauth_response_with_missing_access_token(): void
    {
        $user = User::factory()->create();
        $state = $this->createValidSession($user);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['status' => 'success'], 200),
        ]);

        $response = $this->get("/api/picker/mobile/callback?state={$state}&code=123&picked_file_ids=file_123");

        $response->assertRedirect();

        $this->assertDatabaseHas('picker_mobile_returns', [
            'user_id' => $user->id,
            'status' => 'failed',
            'error_code' => 'oauth_exchange_failed',
        ]);
    }

    public function test_mobile_callback_handles_oauth_connection_exception(): void
    {
        $user = User::factory()->create();
        $state = $this->createValidSession($user);

        Http::fake([
            'https://oauth2.googleapis.com/token' => function () {
                throw new ConnectionException('Timeout or connection failure');
            },
        ]);

        $response = $this->get("/api/picker/mobile/callback?state={$state}&code=123&picked_file_ids=file_123");

        $response->assertRedirect();

        $this->assertDatabaseHas('picker_mobile_returns', [
            'user_id' => $user->id,
            'status' => 'failed',
            'error_code' => 'oauth_exchange_failed',
        ]);
    }

    public function test_mobile_callback_fails_on_missing_drive_file_id(): void
    {
        $user = User::factory()->create();
        $state = $this->createValidSession($user);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'mock'], 200),
        ]);

        $this->mock(GoogleDriveClient::class, function ($mock) {
            $mock->shouldReceive('getFile')->andReturn([
                'id' => '',
                'name' => 'Test File',
                'mime_type' => 'application/pdf',
                'web_view_link' => 'https://drive.google.com/...',
            ]);
        });

        $this->mockValidCredentials();

        $response = $this->get("/api/picker/mobile/callback?state={$state}&code=123&picked_file_ids=file_123");

        $response->assertRedirect();

        $this->assertDatabaseHas('picker_mobile_returns', [
            'user_id' => $user->id,
            'status' => 'failed',
            'error_code' => 'file_not_accessible',
        ]);

        $this->assertDatabaseCount('picker_tickets', 0);
    }

    public function test_web_complete_fails_on_missing_drive_file_id(): void
    {
        $user = User::factory()->create();
        $state = $this->createValidSession($user, 'web');

        $this->mock(GoogleDriveClient::class, function ($mock) {
            $mock->shouldReceive('getFile')->andReturn([
                'id' => '',
                'name' => 'Test File',
                'mime_type' => 'application/pdf',
                'web_view_link' => 'https://drive.google.com/...',
            ]);
        });

        $this->mockValidCredentials();

        config(['app.url' => 'https://brooklynai.com']);

        $response = $this->postJson('/api/picker/complete', [
            'state' => $state,
            'file_id' => 'file_123',
        ], [
            'Origin' => 'https://brooklynai.com',
        ]);

        $response->assertOk();
        $response->assertJson([
            'status' => 'failed',
            'error' => 'file_not_accessible',
        ]);

        $this->assertDatabaseCount('picker_tickets', 0);
    }

    public function test_origin_validation_accepts_valid_referer_when_origin_absent(): void
    {
        config(['app.url' => 'https://brooklynai.com']);

        $response = $this->postJson('/api/picker/complete', [
            'state' => str_repeat('a', 32),
            'file_id' => 'fake_id',
        ], [
            'Referer' => 'https://brooklynai.com/some-page',
        ]);

        $response->assertStatus(410);
    }

    public function test_origin_validation_rejects_invalid_referer_when_origin_absent(): void
    {
        config(['app.url' => 'https://brooklynai.com']);

        $response = $this->postJson('/api/picker/complete', [
            'state' => str_repeat('a', 32),
            'file_id' => 'fake_id',
        ], [
            'Referer' => 'https://evil.com/some-page',
        ]);

        $response->assertStatus(403);
    }

    public function test_origin_validation_accepts_valid_origin(): void
    {
        config(['app.url' => 'https://brooklynai.com']);

        $response = $this->postJson('/api/picker/complete', [
            'state' => str_repeat('a', 32),
            'file_id' => 'fake_id',
        ], [
            'Origin' => 'https://brooklynai.com',
        ]);

        $response->assertStatus(410);
    }

    public function test_origin_validation_rejects_scheme_mismatch(): void
    {
        config(['app.url' => 'https://brooklynai.com']);

        $response = $this->postJson('/api/picker/complete', [
            'state' => str_repeat('a', 32),
            'file_id' => 'fake_id',
        ], [
            'Origin' => 'http://brooklynai.com',
        ]);

        $response->assertStatus(403);
    }

    public function test_origin_validation_rejects_host_mismatch(): void
    {
        config(['app.url' => 'https://brooklynai.com']);

        $response = $this->postJson('/api/picker/complete', [
            'state' => str_repeat('a', 32),
            'file_id' => 'fake_id',
        ], [
            'Origin' => 'https://evil.com',
        ]);

        $response->assertStatus(403);
    }

    public function test_origin_validation_rejects_port_mismatch(): void
    {
        config(['app.url' => 'https://brooklynai.com']);

        $response = $this->postJson('/api/picker/complete', [
            'state' => str_repeat('a', 32),
            'file_id' => 'fake_id',
        ], [
            'Origin' => 'https://brooklynai.com:8080',
        ]);

        $response->assertStatus(403);
    }

    public function test_origin_validation_rejects_missing_origin_and_referer(): void
    {
        config(['app.url' => 'https://brooklynai.com']);

        $response = $this->postJson('/api/picker/complete', [
            'state' => str_repeat('a', 32),
            'file_id' => 'fake_id',
        ]);

        $response->assertStatus(403);
    }

    public function test_origin_validation_rejects_invalid_scheme(): void
    {
        config(['app.url' => 'https://brooklynai.com']);

        $response = $this->postJson('/api/picker/complete', [
            'state' => str_repeat('a', 32),
            'file_id' => 'fake_id',
        ], [
            'Origin' => 'ftp://brooklynai.com',
        ]);

        $response->assertStatus(403);
    }

    public function test_origin_validation_rejects_userinfo_in_origin(): void
    {
        config(['app.url' => 'https://brooklynai.com']);

        $response = $this->postJson('/api/picker/complete', [
            'state' => str_repeat('a', 32),
            'file_id' => 'fake_id',
        ], [
            'Origin' => 'https://user:pass@brooklynai.com',
        ]);

        $response->assertStatus(403);
    }

    public function test_origin_validation_rejects_origin_with_path_or_query(): void
    {
        config(['app.url' => 'https://brooklynai.com']);

        $response = $this->postJson('/api/picker/complete', [
            'state' => str_repeat('a', 32),
            'file_id' => 'fake_id',
        ], [
            'Origin' => 'https://brooklynai.com/some-path',
        ]);

        $response->assertStatus(403);

        $response = $this->postJson('/api/picker/complete', [
            'state' => str_repeat('a', 32),
            'file_id' => 'fake_id',
        ], [
            'Origin' => 'https://brooklynai.com?query=1',
        ]);

        $response->assertStatus(403);
    }

    public function test_origin_validation_accepts_valid_referer_with_path(): void
    {
        config(['app.url' => 'https://brooklynai.com']);

        $response = $this->postJson('/api/picker/complete', [
            'state' => str_repeat('a', 32),
            'file_id' => 'fake_id',
        ], [
            'Referer' => 'https://brooklynai.com/some/deep/path?query=123',
        ]);

        $response->assertStatus(410);
    }

    public function test_origin_validation_accepts_https_default_ports(): void
    {
        config(['app.url' => 'https://brooklynai.com:443']);

        $response = $this->postJson('/api/picker/complete', [
            'state' => str_repeat('a', 32),
            'file_id' => 'fake_id',
        ], [
            'Origin' => 'https://brooklynai.com',
        ]);

        $response->assertStatus(410);

        config(['app.url' => 'https://brooklynai.com']);

        $response = $this->postJson('/api/picker/complete', [
            'state' => str_repeat('a', 32),
            'file_id' => 'fake_id',
        ], [
            'Origin' => 'https://brooklynai.com:443',
        ]);

        $response->assertStatus(410);
    }

    public function test_origin_validation_rejects_invalid_origin_even_with_valid_referer(): void
    {
        config(['app.url' => 'https://brooklynai.com']);

        $response = $this->postJson('/api/picker/complete', [
            'state' => str_repeat('a', 32),
            'file_id' => 'fake_id',
        ], [
            'Origin' => 'https://evil.com',
            'Referer' => 'https://brooklynai.com/some-page',
        ]);

        $response->assertStatus(403);
    }

    public function test_origin_validation_accepts_http_default_port_normalization(): void
    {
        config(['app.url' => 'http://brooklynai.com:80']);

        $response = $this->postJson('/api/picker/complete', [
            'state' => str_repeat('a', 32),
            'file_id' => 'fake_id',
        ], [
            'Origin' => 'http://brooklynai.com',
        ]);

        $response->assertStatus(410);

        config(['app.url' => 'http://brooklynai.com']);

        $response = $this->postJson('/api/picker/complete', [
            'state' => str_repeat('a', 32),
            'file_id' => 'fake_id',
        ], [
            'Origin' => 'http://brooklynai.com:80',
        ]);

        $response->assertStatus(410);
    }

    public function test_origin_validation_rejects_referer_with_userinfo(): void
    {
        config(['app.url' => 'https://brooklynai.com']);

        $response = $this->postJson('/api/picker/complete', [
            'state' => str_repeat('a', 32),
            'file_id' => 'fake_id',
        ], [
            'Referer' => 'https://user:pass@brooklynai.com/some-page',
        ]);

        $response->assertStatus(403);
    }

    public function test_mobile_callback_creates_ticket_and_return_on_success(): void
    {
        $user = User::factory()->create();
        $state = $this->createValidSession($user);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'mock'], 200),
        ]);

        $this->mock(GoogleDriveClient::class, function ($mock) {
            $mock->shouldReceive('getFile')->andReturn([
                'id' => 'file_123',
                'name' => 'Test File',
                'mime_type' => 'application/pdf',
                'web_view_link' => 'https://drive.google.com/...',
            ]);
        });

        $this->mockValidCredentials();

        $response = $this->get("/api/picker/mobile/callback?state={$state}&code=123&picked_file_ids=file_123");

        $response->assertRedirect();

        // Security headers must be present on the OAuth callback redirect itself.
        $this->assertStringContainsString(
            'no-store',
            $response->headers->get('Cache-Control', '')
        );

        $response->assertHeader('Pragma', 'no-cache');
        $response->assertHeader('Referrer-Policy', 'no-referrer');

        $this->assertDatabaseHas('picker_tickets', [
            'user_id' => $user->id,
            'file_id' => 'file_123',
        ]);

        $this->assertDatabaseHas('picker_mobile_returns', [
            'user_id' => $user->id,
            'status' => 'success',
        ]);
    }

    public function test_transaction_rolls_back_if_mobile_return_creation_fails(): void
    {
        $user = User::factory()->create();
        $state = $this->createValidSession($user);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'mock'], 200),
        ]);

        $this->mock(GoogleDriveClient::class, function ($mock) {
            $mock->shouldReceive('getFile')->andReturn([
                'id' => 'file_123',
                'name' => 'Test File',
                'mime_type' => 'application/pdf',
                'web_view_link' => 'https://drive.google.com/...',
            ]);
        });

        $this->mockValidCredentials();

        $repoMock = Mockery::mock(PickerMobileReturnRepository::class);

        $repoMock->shouldReceive('save')
            ->andReturnUsing(function (PickerMobileReturn $return) {
                if ($return->isSuccess()) {
                    throw new \RuntimeException('Simulated repository failure');
                }

                return $return;
            });

        $this->app->instance(PickerMobileReturnRepository::class, $repoMock);

        $response = $this->get("/api/picker/mobile/callback?state={$state}&code=123&picked_file_ids=file_123");

        $response->assertRedirect();

        $this->assertDatabaseCount('picker_tickets', 0);
    }

    public function test_mobile_return_renders_success_deep_link(): void
    {
        $user = User::factory()->create();
        $rawToken = 'raw_token_123';

        PickerMobileReturnModel::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $rawToken),
            'status' => 'success',
            'raw_ticket' => 'ticket_123',
            'expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->get("/picker/mobile/return?rt={$rawToken}");

        $response->assertOk();
        $response->assertViewIs('integrations::picker.deep-link-redirect');
        $response->assertViewHas('deepLink', 'brooklynai://picker/result?status=success&ticket=ticket_123');

        $this->assertStringContainsString(
            'no-store',
            $response->headers->get('Cache-Control', '')
        );

        $response->assertHeader('Referrer-Policy', 'no-referrer');
    }

    public function test_mobile_return_token_is_one_time_use(): void
    {
        $user = User::factory()->create();
        $rawToken = 'raw_token_123';

        PickerMobileReturnModel::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $rawToken),
            'status' => 'success',
            'raw_ticket' => 'ticket_123',
            'expires_at' => now()->addMinutes(5),
        ]);

        $firstAttempt = $this->get("/picker/mobile/return?rt={$rawToken}");
        $firstAttempt->assertOk();

        $secondAttempt = $this->get("/picker/mobile/return?rt={$rawToken}");
        $secondAttempt->assertStatus(410);
    }

    public function test_mobile_return_returns_410_for_expired_token(): void
    {
        $user = User::factory()->create();
        $rawToken = 'expired_token_123';

        PickerMobileReturnModel::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $rawToken),
            'status' => 'success',
            'raw_ticket' => 'ticket_123',
            'expires_at' => now()->subMinute(),
        ]);

        $response = $this->get("/picker/mobile/return?rt={$rawToken}");

        $response->assertStatus(410);
    }
}
