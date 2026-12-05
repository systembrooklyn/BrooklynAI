<?php

namespace Tests\Feature\Integrations\Picker;

use App\Models\User;
use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Connections\Core\ValueObjects\ResolvedGoogleCredentials;
use App\Modules\Integrations\Infrastructure\Eloquent\PickerSessionModel;
use App\Modules\Integrations\Infrastructure\Google\Drive\GoogleDriveClient;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class PickerPlatformSeparationTest extends TestCase
{
    use RefreshDatabase;

    private const VALID_ORIGIN = 'https://brooklynai.com';

    private function createSession(User $user, string $platform, ?string $rawState = null): string
    {
        $rawState ??= Str::random(40);

        PickerSessionModel::create([
            'user_id'    => $user->id,
            'nonce_hash' => hash('sha256', $rawState),
            'platform'   => $platform,
            'expires_at' => now()->addMinutes(5),
        ]);

        return $rawState;
    }

    private function createExpiredSession(User $user, string $platform, ?string $rawState = null): string
    {
        $rawState ??= Str::random(40);

        PickerSessionModel::create([
            'user_id'    => $user->id,
            'nonce_hash' => hash('sha256', $rawState),
            'platform'   => $platform,
            'expires_at' => now()->subMinute(),
        ]);

        return $rawState;
    }

    private function createConsumedSession(User $user, string $platform, ?string $rawState = null): string
    {
        $rawState ??= Str::random(40);

        PickerSessionModel::create([
            'user_id'    => $user->id,
            'nonce_hash' => hash('sha256', $rawState),
            'platform'   => $platform,
            'consumed_at' => now(),
            'expires_at' => now()->addMinutes(5),
        ]);

        return $rawState;
    }

    private function mockDriveSuccess(): void
    {
        $this->mock(GoogleDriveClient::class, function ($mock) {
            $mock->shouldReceive('getFile')->andReturn([
                'id'            => 'file_123',
                'name'          => 'Test File',
                'mime_type'     => 'application/pdf',
                'web_view_link' => 'https://drive.google.com/...',
            ]);
        });
    }

    private function mockMobileOAuthSuccess(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'mock'], 200),
        ]);
    }

    private function mockValidCredentials(): void
    {
        $this->mock(GoogleCredentialsResolver::class, function ($mock) {
            $mock->shouldReceive('resolve')->andReturn(
                new ResolvedGoogleCredentials('access', 'refresh', new DateTimeImmutable('+1 hour'))
            );
        });
    }

    private function webCompleteHeaders(): array
    {
        return ['Origin' => self::VALID_ORIGIN];
    }

    public function test_hosted_web_page_accepts_web_session(): void
    {
        $user = User::factory()->create();
        $state = $this->createSession($user, 'web');

        $response = $this->get("/picker/hosted?state={$state}");

        $response->assertOk();
        $response->assertViewIs('integrations::picker.hosted');
    }

    public function test_hosted_page_accepts_spa_session_with_app_origin(): void
    {
        config(['app.url' => 'https://console.example.test']);
        config(['app.frontend_url' => 'https://website.example.test']);

        $user = User::factory()->create();
        $state = $this->createSession($user, 'spa');

        $response = $this->get("/picker/hosted?state={$state}");

        $response->assertOk();
        $response->assertViewIs('integrations::picker.hosted');
        // SPA sessions reply to this server's own origin, never the
        // website origin.
        $response->assertViewHas('expectedOrigin', 'https://console.example.test');
    }

    public function test_hosted_page_web_session_keeps_frontend_origin(): void
    {
        config(['app.url' => 'https://console.example.test']);
        config(['app.frontend_url' => 'https://website.example.test']);

        $user = User::factory()->create();
        $state = $this->createSession($user, 'web');

        $response = $this->get("/picker/hosted?state={$state}");

        $response->assertOk();
        $response->assertViewHas('expectedOrigin', 'https://website.example.test');
    }

    public function test_hosted_web_page_rejects_mobile_session(): void
    {
        $user = User::factory()->create();
        $state = $this->createSession($user, 'mobile');

        $response = $this->get("/picker/hosted?state={$state}");

        $response->assertStatus(410);
        $response->assertViewIs('integrations::picker.error');

        $session = PickerSessionModel::where('nonce_hash', hash('sha256', $state))->first();
        $this->assertNull($session->consumed_at, 'Mobile session must not be consumed by the web-hosted page.');
    }

    public function test_web_complete_accepts_web_session(): void
    {
        config(['app.url' => self::VALID_ORIGIN]);
        $user = User::factory()->create();
        $state = $this->createSession($user, 'web');

        $this->mockDriveSuccess();
        $this->mockValidCredentials();

        $response = $this->from('127.0.0.1')->postJson('/api/picker/complete', [
            'state'   => $state,
            'file_id' => 'file_123',
        ], $this->webCompleteHeaders());

        $response->assertOk();
        $response->assertJson(['status' => 'ok']);

        $session = PickerSessionModel::where('nonce_hash', hash('sha256', $state))->first();
        $this->assertNotNull($session->consumed_at);
        $this->assertDatabaseCount('picker_tickets', 1);
    }

    public function test_complete_accepts_spa_session(): void
    {
        config(['app.url' => self::VALID_ORIGIN]);
        $user = User::factory()->create();
        $state = $this->createSession($user, 'spa');

        $this->mockDriveSuccess();
        $this->mockValidCredentials();

        $response = $this->from('127.0.0.1')->postJson('/api/picker/complete', [
            'state'   => $state,
            'file_id' => 'file_123',
        ], $this->webCompleteHeaders());

        $response->assertOk();
        $response->assertJson(['status' => 'ok']);

        $session = PickerSessionModel::where('nonce_hash', hash('sha256', $state))->first();
        $this->assertNotNull($session->consumed_at);
        $this->assertDatabaseCount('picker_tickets', 1);
    }

    public function test_web_complete_rejects_mobile_session(): void
    {
        config(['app.url' => self::VALID_ORIGIN]);
        $user = User::factory()->create();
        $state = $this->createSession($user, 'mobile');

        $response = $this->from('127.0.0.1')->postJson('/api/picker/complete', [
            'state'   => $state,
            'file_id' => 'file_123',
        ], $this->webCompleteHeaders());

        $response->assertStatus(410);
        $response->assertJson([
            'status' => 'failed',
            'error'  => 'picker_session_wrong_platform',
        ]);

        $session = PickerSessionModel::where('nonce_hash', hash('sha256', $state))->first();
        $this->assertNull($session->consumed_at, 'Mobile session must not be consumed by web complete.');
        $this->assertDatabaseCount('picker_tickets', 0);
    }

    public function test_mobile_callback_accepts_mobile_session(): void
    {
        $user = User::factory()->create();
        $state = $this->createSession($user, 'mobile');

        $this->mockMobileOAuthSuccess();
        $this->mockDriveSuccess();
        $this->mockValidCredentials();

        $response = $this->get("/api/picker/mobile/callback?state={$state}&code=123&picked_file_ids=file_123");

        $response->assertRedirect();

        $session = PickerSessionModel::where('nonce_hash', hash('sha256', $state))->first();
        $this->assertNotNull($session->consumed_at);
        $this->assertDatabaseCount('picker_tickets', 1);
        $this->assertDatabaseCount('picker_mobile_returns', 1);
    }

    public function test_mobile_callback_verifies_file_with_drive_connection_credentials(): void
    {
        $user = User::factory()->create();
        $state = $this->createSession($user, 'mobile');

        $connection = \App\Modules\Connections\Infrastructure\Eloquent\ConnectionModel::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'external_account_id' => 'picker-mobile-'.uniqid(),
            'access_token' => 'access',
            'refresh_token' => 'refresh',
            'email' => $user->email,
            'scopes' => ['https://www.googleapis.com/auth/drive.file'],
            'status' => 'active',
        ]);

        $this->mockMobileOAuthSuccess();
        $this->mockDriveSuccess();
        // Regression: the callback must resolve the drive.file
        // connection's credentials. Resolving with null reads the
        // legacy login token (no Drive scope) and every picked file
        // fails verification as file_not_accessible.
        $this->mock(GoogleCredentialsResolver::class, function ($mock) use ($user, $connection) {
            $mock->shouldReceive('resolve')
                ->with($user->id, $connection->id)
                ->andReturn(new ResolvedGoogleCredentials('access', 'refresh', new DateTimeImmutable('+1 hour')));
        });

        $response = $this->get("/api/picker/mobile/callback?state={$state}&code=123&picked_file_ids=file_123");

        $response->assertRedirect();
        $this->assertDatabaseCount('picker_tickets', 1);

        $return = \App\Modules\Integrations\Infrastructure\Eloquent\PickerMobileReturnModel::query()->latest('id')->first();
        $this->assertNotNull($return);
        $this->assertSame(\App\Modules\Integrations\Core\Entities\PickerMobileReturn::STATUS_SUCCESS, $return->status);
    }

    public function test_mobile_callback_rejects_web_session(): void
    {
        $user = User::factory()->create();
        $state = $this->createSession($user, 'web');

        $response = $this->get("/api/picker/mobile/callback?state={$state}&code=123&picked_file_ids=file_123");

        $response->assertStatus(410);
        $response->assertViewIs('integrations::picker.error');

        $session = PickerSessionModel::where('nonce_hash', hash('sha256', $state))->first();
        $this->assertNull($session->consumed_at, 'Web session must not be consumed by mobile callback.');
        $this->assertDatabaseCount('picker_tickets', 0);
        $this->assertDatabaseCount('picker_mobile_returns', 0);
    }

    public function test_mobile_callback_rejects_spa_session(): void
    {
        $user = User::factory()->create();
        $state = $this->createSession($user, 'spa');

        $response = $this->get("/api/picker/mobile/callback?state={$state}&code=123&picked_file_ids=file_123");

        $response->assertStatus(410);
        $response->assertViewIs('integrations::picker.error');

        $session = PickerSessionModel::where('nonce_hash', hash('sha256', $state))->first();
        $this->assertNull($session->consumed_at, 'SPA session must not be consumed by mobile callback.');
        $this->assertDatabaseCount('picker_tickets', 0);
        $this->assertDatabaseCount('picker_mobile_returns', 0);
    }

    public function test_wrong_platform_attempt_does_not_consume_session(): void
    {
        config(['app.url' => self::VALID_ORIGIN]);
        $user = User::factory()->create();
        $state = $this->createSession($user, 'mobile');

        // Wrong-platform attempt: web completion for a mobile session.
        $response = $this->from('127.0.0.1')->postJson('/api/picker/complete', [
            'state'   => $state,
            'file_id' => 'file_123',
        ], $this->webCompleteHeaders());

        $response->assertStatus(410);
        $response->assertJson([
            'status' => 'failed',
            'error'  => 'picker_session_wrong_platform',
        ]);

        $session = PickerSessionModel::where('nonce_hash', hash('sha256', $state))->first();
        $this->assertNull($session->consumed_at, 'Wrong-platform attempt must not consume the session.');

        // Correct-platform attempt must still succeed.
        $this->mockMobileOAuthSuccess();
        $this->mockDriveSuccess();
        $this->mockValidCredentials();

        $response = $this->get("/api/picker/mobile/callback?state={$state}&code=123&picked_file_ids=file_123");
        $response->assertRedirect();

        $session->refresh();
        $this->assertNotNull($session->consumed_at, 'Correct-platform attempt must consume the session.');
    }

    public function test_correct_platform_attempt_still_consumes_one_time(): void
    {
        config(['app.url' => self::VALID_ORIGIN]);
        $user = User::factory()->create();
        $state = $this->createSession($user, 'web');

        $this->mockDriveSuccess();
        $this->mockValidCredentials();

        $first = $this->from('127.0.0.1')->postJson('/api/picker/complete', [
            'state'   => $state,
            'file_id' => 'file_123',
        ], $this->webCompleteHeaders());
        $first->assertOk();
        $first->assertJson(['status' => 'ok']);

        $second = $this->from('127.0.0.1')->postJson('/api/picker/complete', [
            'state'   => $state,
            'file_id' => 'file_123',
        ], $this->webCompleteHeaders());
        $second->assertStatus(410);
        $second->assertJson([
            'status' => 'failed',
            'error'  => 'picker_session_consumed',
        ]);
    }

    public function test_expired_session_rejected_for_correct_platform(): void
    {
        config(['app.url' => self::VALID_ORIGIN]);

        // Web path
        $webUser = User::factory()->create();
        $webState = $this->createExpiredSession($webUser, 'web');

        $response = $this->from('127.0.0.1')->postJson('/api/picker/complete', [
            'state'   => $webState,
            'file_id' => 'file_123',
        ], $this->webCompleteHeaders());

        $response->assertStatus(410);
        $response->assertJson([
            'status' => 'failed',
            'error'  => 'picker_session_expired',
        ]);

        // Mobile path
        $mobileUser = User::factory()->create();
        $mobileState = $this->createExpiredSession($mobileUser, 'mobile');

        $response = $this->get("/api/picker/mobile/callback?state={$mobileState}&code=123&picked_file_ids=file_123");
        $response->assertStatus(410);
        $response->assertViewIs('integrations::picker.error');
    }

    public function test_consumed_session_rejected_for_correct_platform(): void
    {
        config(['app.url' => self::VALID_ORIGIN]);

        // Web path
        $webUser = User::factory()->create();
        $webState = $this->createConsumedSession($webUser, 'web');

        $response = $this->from('127.0.0.1')->postJson('/api/picker/complete', [
            'state'   => $webState,
            'file_id' => 'file_123',
        ], $this->webCompleteHeaders());

        $response->assertStatus(410);
        $response->assertJson([
            'status' => 'failed',
            'error'  => 'picker_session_consumed',
        ]);

        // Mobile path
        $mobileUser = User::factory()->create();
        $mobileState = $this->createConsumedSession($mobileUser, 'mobile');

        $response = $this->get("/api/picker/mobile/callback?state={$mobileState}&code=123&picked_file_ids=file_123");
        $response->assertStatus(410);
        $response->assertViewIs('integrations::picker.error');
    }
}

