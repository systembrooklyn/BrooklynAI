<?php

namespace Tests\Feature\Integrations\Picker;

use App\Models\User;
use App\Modules\Automation\Infrastructure\Eloquent\WorkflowModel;
use App\Modules\Automation\Infrastructure\Eloquent\WorkflowStepModel;
use App\Modules\Automation\Infrastructure\Eloquent\WorkflowTriggerModel;
use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Connections\Core\ValueObjects\ResolvedGoogleCredentials;
use App\Modules\Connections\Infrastructure\Eloquent\ConnectionModel;
use App\Modules\Integrations\Infrastructure\Eloquent\PickerTicketModel;
use App\Modules\Integrations\Infrastructure\Google\Drive\GoogleDriveClient;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PickerWorkflowAttachTest extends TestCase
{
    use RefreshDatabase;

    private const SHEET_MIME = 'application/vnd.google-apps.spreadsheet';
    private const FORM_MIME = 'application/vnd.google-apps.form';
    private const FOLDER_MIME = 'application/vnd.google-apps.folder';

    private function createUser(): User
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        ConnectionModel::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'external_account_id' => 'sub-picker-attach',
            'access_token' => 'conn-access',
            'refresh_token' => 'conn-refresh',
            'token_expires_at' => now()->addHour(),
            'scopes' => ['https://www.googleapis.com/auth/drive.file'],
            'status' => 'active',
        ]);

        return $user;
    }

    private function createWorkflow(User $user, string $status = 'paused'): WorkflowModel
    {
        return WorkflowModel::create([
            'user_id' => $user->id,
            'name' => 'Picker attach',
            'status' => $status,
        ]);
    }

    private function createSheetsStep(WorkflowModel $workflow, int $position = 0): WorkflowStepModel
    {
        return WorkflowStepModel::create([
            'workflow_id' => $workflow->id,
            'position' => $position,
            'integration_key' => 'google.sheets',
            'action_key' => 'append_row',
            'connection_id' => null,
            'config' => ['sheet_name' => 'Sheet1'],
        ]);
    }

    private function createDriveTrigger(WorkflowModel $workflow): WorkflowTriggerModel
    {
        return WorkflowTriggerModel::create([
            'workflow_id' => $workflow->id,
            'integration_key' => 'google.drive',
            'trigger_key' => 'file_created',
            'connection_id' => null,
            'strategy' => 'poll',
            'config' => [],
        ]);
    }

    /** @return array{0: string, 1: PickerTicketModel} */
    private function createTicket(User $user, string $fileId, string $mimeType, string $resourceType): array
    {
        $rawTicket = bin2hex(random_bytes(32));

        $ticket = PickerTicketModel::create([
            'user_id' => $user->id,
            'ticket_hash' => hash('sha256', $rawTicket),
            'file_id' => $fileId,
            'name' => 'Picked Resource',
            'mime_type' => $mimeType,
            'resource_type' => $resourceType,
            'web_view_link' => 'https://drive.google.com/file/d/'.$fileId,
            'expires_at' => now()->addMinutes(5),
        ]);

        return [$rawTicket, $ticket];
    }

    private function mockValidCredentials(): void
    {
        $this->mock(GoogleCredentialsResolver::class, function ($mock) {
            $mock->shouldReceive('resolve')->andReturn(
                new ResolvedGoogleCredentials('access', 'refresh', new DateTimeImmutable('+1 hour'))
            );
        });
    }

    private function mockDriveFile(string $fileId, string $mimeType): void
    {
        $this->mock(GoogleDriveClient::class, function ($mock) use ($fileId, $mimeType) {
            $mock->shouldReceive('getFile')->andReturn([
                'id' => $fileId,
                'name' => 'Picked Resource',
                'mime_type' => $mimeType,
                'web_view_link' => 'https://drive.google.com/file/d/'.$fileId,
            ]);
        });
    }

    public function test_attach_spreadsheet_to_sheets_step_persists_spreadsheet_id(): void
    {
        $user = $this->createUser();
        $workflow = $this->createWorkflow($user);
        $step = $this->createSheetsStep($workflow);
        [$rawTicket] = $this->createTicket($user, 'sheet_123', self::SHEET_MIME, 'spreadsheet');
        $this->mockValidCredentials();
        $this->mockDriveFile('sheet_123', self::SHEET_MIME);

        $response = $this->postJson('/api/picker/attach', [
            'ticket' => $rawTicket,
            'workflow_id' => $workflow->id,
            'node_type' => 'action',
            // Steps are addressed by position, not row id.
            'node_id' => 0,
        ]);

        $response->assertOk();
        $response->assertJson([
            'status' => 'ok',
            'workflow_id' => $workflow->id,
            'node_type' => 'action',
            'node_id' => 0,
            'config_key' => 'spreadsheet_id',
            'resource' => ['id' => 'sheet_123', 'resource_type' => 'spreadsheet'],
        ]);

        $this->assertSame('sheet_123', $step->fresh()->config['spreadsheet_id']);
        // The pre-existing config entry is preserved, not wiped.
        $this->assertSame('Sheet1', $step->fresh()->config['sheet_name']);
        // The ticket was consumed exactly once.
        $this->assertNotNull(PickerTicketModel::query()->where('file_id', 'sheet_123')->first()->consumed_at);
    }

    public function test_attach_folder_to_drive_trigger_persists_folder_id(): void
    {
        $user = $this->createUser();
        $workflow = $this->createWorkflow($user);
        $trigger = $this->createDriveTrigger($workflow);
        [$rawTicket] = $this->createTicket($user, 'folder_9', self::FOLDER_MIME, 'folder');
        $this->mockValidCredentials();
        $this->mockDriveFile('folder_9', self::FOLDER_MIME);

        $response = $this->postJson('/api/picker/attach', [
            'ticket' => $rawTicket,
            'workflow_id' => $workflow->id,
            'node_type' => 'trigger',
            'node_id' => $trigger->id,
        ]);

        $response->assertOk();
        $response->assertJson(['config_key' => 'folder_id']);
        $this->assertSame('folder_9', $trigger->fresh()->config['folder_id']);
    }

    public function test_attach_wrong_resource_type_is_422_and_ticket_survives(): void
    {
        $user = $this->createUser();
        $workflow = $this->createWorkflow($user);
        $this->createSheetsStep($workflow);
        [$rawTicket, $ticket] = $this->createTicket($user, 'form_1', self::FORM_MIME, 'form');

        $response = $this->postJson('/api/picker/attach', [
            'ticket' => $rawTicket,
            'workflow_id' => $workflow->id,
            'node_type' => 'action',
            'node_id' => 0,
        ]);

        $response->assertStatus(422);
        $response->assertJson(['error' => 'wrong_resource_type']);
        // Rejected before redeem: the ticket is still usable.
        $this->assertNull($ticket->fresh()->consumed_at);
    }

    public function test_attach_with_already_redeemed_ticket_fails(): void
    {
        $user = $this->createUser();
        $workflow = $this->createWorkflow($user);
        $this->createSheetsStep($workflow);
        [$rawTicket] = $this->createTicket($user, 'sheet_123', self::SHEET_MIME, 'spreadsheet');
        $this->mockValidCredentials();
        $this->mockDriveFile('sheet_123', self::SHEET_MIME);

        $this->postJson('/api/picker/attach', [
            'ticket' => $rawTicket,
            'workflow_id' => $workflow->id,
            'node_type' => 'action',
            'node_id' => 0,
        ])->assertOk();

        // Second attach of the same ticket: already consumed.
        $this->postJson('/api/picker/attach', [
            'ticket' => $rawTicket,
            'workflow_id' => $workflow->id,
            'node_type' => 'action',
            'node_id' => 0,
        ])->assertStatus(410);
    }

    public function test_attach_to_another_users_workflow_is_403(): void
    {
        $user = $this->createUser();
        $other = User::factory()->create();
        $workflow = $this->createWorkflow($other);
        $this->createSheetsStep($workflow);
        [$rawTicket] = $this->createTicket($user, 'sheet_123', self::SHEET_MIME, 'spreadsheet');

        $response = $this->postJson('/api/picker/attach', [
            'ticket' => $rawTicket,
            'workflow_id' => $workflow->id,
            'node_type' => 'action',
            'node_id' => 0,
        ]);

        $response->assertForbidden();
        $response->assertJson(['error' => 'workflow_not_owned']);
    }

    public function test_picker_resources_returns_persisted_resource_without_a_ticket(): void
    {
        $user = $this->createUser();
        $workflow = $this->createWorkflow($user);
        $trigger = $this->createDriveTrigger($workflow);
        $trigger->config = ['folder_id' => 'folder_9'];
        $trigger->save();
        $step = $this->createSheetsStep($workflow);
        $step->config = ['sheet_name' => 'Sheet1', 'spreadsheet_id' => 'sheet_123'];
        $step->save();

        $this->mockValidCredentials();
        $this->mock(GoogleDriveClient::class, function ($mock) {
            $mock->shouldReceive('getFile')->andReturnValues([
                [
                    'id' => 'folder_9',
                    'name' => 'Watched Folder',
                    'mime_type' => self::FOLDER_MIME,
                    'web_view_link' => 'https://drive.google.com/folder_9',
                ],
                [
                    'id' => 'sheet_123',
                    'name' => 'Budget',
                    'mime_type' => self::SHEET_MIME,
                    'web_view_link' => 'https://drive.google.com/sheet_123',
                ],
            ]);
        });

        $response = $this->getJson('/api/workflows/'.$workflow->id.'/picker-resources');

        $response->assertOk();
        $response->assertJsonPath('trigger.config_key', 'folder_id');
        $response->assertJsonPath('trigger.resource.id', 'folder_9');
        $response->assertJsonPath('trigger.resource.name', 'Watched Folder');
        $response->assertJsonPath('steps.0.config_key', 'spreadsheet_id');
        $response->assertJsonPath('steps.0.resource.id', 'sheet_123');
        $response->assertJsonPath('steps.0.resource.resource_type', 'spreadsheet');
    }

    public function test_picker_resources_marks_unavailable_resource_instead_of_failing(): void
    {
        $user = $this->createUser();
        $workflow = $this->createWorkflow($user);
        $step = $this->createSheetsStep($workflow);
        $step->config = ['spreadsheet_id' => 'sheet_gone'];
        $step->save();

        $this->mockValidCredentials();
        $this->mock(GoogleDriveClient::class, function ($mock) {
            $mock->shouldReceive('getFile')->andThrow(new \RuntimeException('not found'));
        });

        $response = $this->getJson('/api/workflows/'.$workflow->id.'/picker-resources');

        $response->assertOk();
        $response->assertJsonPath('steps.0.resource.id', 'sheet_gone');
        $response->assertJsonPath('steps.0.resource.error', 'resource_unavailable');
    }
}
