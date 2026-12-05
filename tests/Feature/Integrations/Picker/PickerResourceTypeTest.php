<?php

namespace Tests\Feature\Integrations\Picker;

use App\Models\User;
use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Connections\Core\ValueObjects\ResolvedGoogleCredentials;
use App\Modules\Connections\Infrastructure\Eloquent\ConnectionModel;
use App\Modules\Integrations\Core\ValueObjects\PickerResourceType;
use App\Modules\Integrations\Infrastructure\Eloquent\PickerSessionModel;
use App\Modules\Integrations\Infrastructure\Google\Drive\GoogleDriveClient;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PickerResourceTypeTest extends TestCase
{
    use RefreshDatabase;

    private const SHEET_MIME = 'application/vnd.google-apps.spreadsheet';

    private function createDriveConnection(User $user): void
    {
        ConnectionModel::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'external_account_id' => 'sub-picker',
            'access_token' => 'conn-access',
            'refresh_token' => 'conn-refresh',
            'token_expires_at' => now()->addHour(),
            'scopes' => ['https://www.googleapis.com/auth/drive.file'],
            'status' => 'active',
        ]);
    }

    private function createValidSession(User $user, string $platform = 'web', ?string $resourceType = null): string
    {
        $rawState = 'raw_state_resource_type_1234567890';

        $attributes = [
            'user_id' => $user->id,
            'nonce_hash' => hash('sha256', $rawState),
            'platform' => $platform,
            'expires_at' => now()->addMinutes(5),
        ];

        if ($resourceType !== null) {
            $attributes['resource_type'] = $resourceType;
        }

        PickerSessionModel::create($attributes);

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

    private function mockDriveFile(string $mimeType, string $fileId = 'file_123'): void
    {
        $this->mock(GoogleDriveClient::class, function ($mock) use ($mimeType, $fileId) {
            $mock->shouldReceive('getFile')->andReturn([
                'id' => $fileId,
                'name' => 'Test File',
                'mime_type' => $mimeType,
                'web_view_link' => 'https://drive.google.com/...',
            ]);
        });
    }

    /** @return array{0: \App\Models\User, 1: string} */
    private function completeRequest(string $state, string $fileId = 'file_123'): \Illuminate\Testing\TestResponse
    {
        config(['app.url' => 'https://brooklynai.com']);

        return $this->postJson('/api/picker/complete', [
            'state' => $state,
            'file_id' => $fileId,
        ], [
            'Origin' => 'https://brooklynai.com',
        ]);
    }

    public function test_start_with_spreadsheet_returns_resource_type(): void
    {
        $user = User::factory()->create();
        $this->createDriveConnection($user);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/picker/start', ['resource_type' => 'spreadsheet']);

        $response->assertOk();
        $response->assertJsonPath('resource_type', 'spreadsheet');
        $this->assertDatabaseHas('picker_sessions', [
            'user_id' => $user->id,
            'resource_type' => 'spreadsheet',
        ]);
    }

    public function test_start_defaults_to_drive_file(): void
    {
        $user = User::factory()->create();
        $this->createDriveConnection($user);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/picker/start');

        $response->assertOk();
        $response->assertJsonPath('resource_type', 'drive_file');
        $this->assertDatabaseHas('picker_sessions', [
            'user_id' => $user->id,
            'resource_type' => 'drive_file',
        ]);
    }

    public function test_start_rejects_unknown_resource_type(): void
    {
        $user = User::factory()->create();
        $this->createDriveConnection($user);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/picker/start', ['resource_type' => 'presentation']);

        $response->assertStatus(422);
        $response->assertJsonPath('error', 'picker_invalid_resource_type');
        $this->assertDatabaseCount('picker_sessions', 0);
    }

    public function test_complete_with_wrong_mime_fails_wrong_resource_type_and_creates_no_ticket(): void
    {
        $user = User::factory()->create();
        $state = $this->createValidSession($user, 'web', 'spreadsheet');

        $this->mockDriveFile('application/pdf');
        $this->mockValidCredentials();

        $response = $this->completeRequest($state);

        $response->assertOk();
        $response->assertJson([
            'status' => 'failed',
            'error' => 'wrong_resource_type',
        ]);
        $this->assertDatabaseCount('picker_tickets', 0);
    }

    public function test_complete_with_spreadsheet_mime_succeeds_and_redeem_returns_resource_type(): void
    {
        $user = User::factory()->create();
        $state = $this->createValidSession($user, 'web', 'spreadsheet');

        $this->mockDriveFile(self::SHEET_MIME);
        $this->mockValidCredentials();

        $response = $this->completeRequest($state);

        $response->assertOk();
        $response->assertJsonPath('status', 'ok');
        $response->assertJsonPath('resource_type', 'spreadsheet');
        $response->assertJsonPath('file.resource_type', 'spreadsheet');

        $this->assertDatabaseHas('picker_tickets', [
            'user_id' => $user->id,
            'file_id' => 'file_123',
            'resource_type' => 'spreadsheet',
        ]);

        Sanctum::actingAs($user);

        $redeem = $this->postJson('/api/picker/redeem', [
            'ticket' => $response->json('ticket'),
        ]);

        $redeem->assertOk();
        $redeem->assertJsonPath('resource_type', 'spreadsheet');
        $redeem->assertJsonPath('file.resource_type', 'spreadsheet');
    }

    public function test_complete_with_default_drive_file_accepts_any_mime(): void
    {
        $user = User::factory()->create();
        // No resource_type stored: legacy row, defaults to drive_file.
        $state = $this->createValidSession($user);

        $this->mockDriveFile('application/pdf');
        $this->mockValidCredentials();

        $response = $this->completeRequest($state);

        $response->assertOk();
        $response->assertJsonPath('status', 'ok');
        $response->assertJsonPath('resource_type', 'drive_file');
        $this->assertDatabaseHas('picker_tickets', [
            'user_id' => $user->id,
            'file_id' => 'file_123',
            'resource_type' => 'drive_file',
        ]);
    }

    public function test_resource_type_mime_matching(): void
    {
        $this->assertTrue(PickerResourceType::matches('drive_file', 'application/pdf'));
        $this->assertTrue(PickerResourceType::matches('drive_file', null));
        $this->assertTrue(PickerResourceType::matches('spreadsheet', self::SHEET_MIME));
        $this->assertFalse(PickerResourceType::matches('spreadsheet', 'application/pdf'));
        $this->assertFalse(PickerResourceType::matches('spreadsheet', null));
        $this->assertTrue(PickerResourceType::matches('form', 'application/vnd.google-apps.form'));
        $this->assertTrue(PickerResourceType::matches('folder', 'application/vnd.google-apps.folder'));
        $this->assertSame('application/vnd.google-apps.spreadsheet', PickerResourceType::mimeFor('spreadsheet'));
        $this->assertNull(PickerResourceType::mimeFor('drive_file'));
        $this->assertFalse(PickerResourceType::isValid('presentation'));
    }
}
