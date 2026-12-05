<?php
namespace Tests\Feature\Execution;

use App\Models\User;
use App\Modules\Automation\Infrastructure\Eloquent\WorkflowModel;
use App\Modules\Automation\Infrastructure\Eloquent\WorkflowStepModel;
use App\Modules\Automation\Infrastructure\Eloquent\WorkflowTriggerModel;
use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Connections\Core\ValueObjects\ResolvedGoogleCredentials;
use App\Modules\Execution\Application\Actions\RunWorkflowAction;
use App\Modules\Execution\Application\DTOs\RunWorkflowInput;
use App\Modules\Execution\Application\Strategies\GoogleSheetsPollStrategy;
use App\Modules\Integrations\Infrastructure\Google\Drive\GoogleDriveClient;
use App\Modules\Integrations\Infrastructure\Google\Gmail\GmailEmailSender;
use App\Modules\Integrations\Infrastructure\Google\Sheets\GoogleSheetsClient;
use DateTimeImmutable;
use Google\Service\Drive as GoogleDriveService;
use Google\Service\Drive\Change;
use Google\Service\Drive\ChangeList;
use Google\Service\Drive\DriveFile;
use Google\Service\Sheets as GoogleSheetsService;
use Google\Service\Sheets\Spreadsheet;
use Google\Service\Sheets\SpreadsheetProperties;
use Google\Service\Sheets\Sheet;
use Google\Service\Sheets\SheetProperties;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

final class GoogleSheetsPollStrategyTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // 1. Real A1 parser test
    // ------------------------------------------------------------------
    public function test_real_a1_parser_handles_quoted_sheet_names_and_validates_ranges(): void
    {
        // Build a real Spreadsheet SDK response with three sheets
        $spreadsheet = new Spreadsheet();
        $spreadsheet->setSpreadsheetId('spreadsheet-id');
        $spreadsheet->setProperties(new SpreadsheetProperties(['title' => 'Test Spreadsheet']));

        $s1p = new SheetProperties();
        $s1p->setSheetId(0);
        $s1p->setTitle('Sheet1');
        $s1 = new Sheet();
        $s1->setProperties($s1p);

        $s2p = new SheetProperties();
        $s2p->setSheetId(123456);
        $s2p->setTitle('Form Responses 1');
        $s2 = new Sheet();
        $s2->setProperties($s2p);

        $s3p = new SheetProperties();
        $s3p->setSheetId(789);
        $s3p->setTitle("John's Sheet");
        $s3 = new Sheet();
        $s3->setProperties($s3p);

        $spreadsheet->setSheets([$s1, $s2, $s3]);

        $resource = Mockery::mock();
        $resource->shouldReceive('get')->andReturn($spreadsheet);

        $service = Mockery::mock(GoogleSheetsService::class);
        $service->spreadsheets = $resource;

        // Real GoogleSheetsClient with a mocked SDK layer
        $client = new class($service) extends GoogleSheetsClient {
            private GoogleSheetsService $service;
            public function __construct(GoogleSheetsService $service) { $this->service = $service; }
            protected function createService(ResolvedGoogleCredentials $credentials): GoogleSheetsService { return $this->service; }
        };

        $creds = new ResolvedGoogleCredentials('access', 'refresh', null);

        // Test 1: Plain sheet name (exclusive end indexes)
        $r1 = $client->parseA1Range($creds, 'spreadsheet-id', 'Sheet1!A1:C10');
        $this->assertSame(0, $r1['sheetId']);
        $this->assertSame(0, $r1['startRowIndex']);
        $this->assertSame(10, $r1['endRowIndex']);
        $this->assertSame(0, $r1['startColumnIndex']);
        $this->assertSame(3, $r1['endColumnIndex']);

        // Test 2: Quoted sheet name with spaces (exclusive end indexes)
        $r2 = $client->parseA1Range($creds, 'spreadsheet-id', "'Form Responses 1'!A1:C10");
        $this->assertSame(123456, $r2['sheetId']);
        $this->assertSame(0, $r2['startRowIndex']);
        $this->assertSame(10, $r2['endRowIndex']);

        // Test 3: Single cell
        $r3 = $client->parseA1Range($creds, 'spreadsheet-id', 'Sheet1!B5');
        $this->assertSame(4, $r3['startRowIndex']);
        $this->assertSame(5, $r3['endRowIndex']);
        $this->assertSame(1, $r3['startColumnIndex']);
        $this->assertSame(2, $r3['endColumnIndex']);

        // Test 4: Escaped apostrophe in quoted name (exclusive end indexes)
        $r4 = $client->parseA1Range($creds, 'spreadsheet-id', "'John''s Sheet'!B2:D4");
        $this->assertSame(789, $r4['sheetId']);
        $this->assertSame(1, $r4['startRowIndex']);
        $this->assertSame(4, $r4['endRowIndex']);
        $this->assertSame(1, $r4['startColumnIndex']);
        $this->assertSame(4, $r4['endColumnIndex']);

        // Test 5: Malformed range
        $this->expectException(\InvalidArgumentException::class);
        $client->parseA1Range($creds, 'spreadsheet-id', 'Sheet1!INVALID');
    }

    // ------------------------------------------------------------------
    // 2. Focused tests for GridRange exclusive end indexes
    // ------------------------------------------------------------------
    public function test_parse_a1_range_produces_correct_exclusive_end_indexes(): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->setSpreadsheetId('test-spreadsheet');
        $spreadsheet->setProperties(new SpreadsheetProperties(['title' => 'Test Spreadsheet']));

        $s1p = new SheetProperties();
        $s1p->setSheetId(0);
        $s1p->setTitle('Sheet1');
        $s1 = new Sheet();
        $s1->setProperties($s1p);
        $spreadsheet->setSheets([$s1]);

        $resource = Mockery::mock();
        $resource->shouldReceive('get')->andReturn($spreadsheet);

        $service = Mockery::mock(GoogleSheetsService::class);
        $service->spreadsheets = $resource;

        $client = new class($service) extends GoogleSheetsClient {
            private GoogleSheetsService $service;
            public function __construct(GoogleSheetsService $service) { $this->service = $service; }
            protected function createService(ResolvedGoogleCredentials $credentials): GoogleSheetsService { return $this->service; }
        };

        $creds = new ResolvedGoogleCredentials('access', 'refresh', null);

        // A1:C10 → startRowIndex=0, endRowIndex=10, startColumnIndex=0, endColumnIndex=3
        $result = $client->parseA1Range($creds, 'test-spreadsheet', 'Sheet1!A1:C10');
        $this->assertSame(0, $result['startRowIndex']);
        $this->assertSame(10, $result['endRowIndex']);
        $this->assertSame(0, $result['startColumnIndex']);
        $this->assertSame(3, $result['endColumnIndex']);

        // B5 → startRowIndex=4, endRowIndex=5, startColumnIndex=1, endColumnIndex=2
        $result = $client->parseA1Range($creds, 'test-spreadsheet', 'Sheet1!B5');
        $this->assertSame(4, $result['startRowIndex']);
        $this->assertSame(5, $result['endRowIndex']);
        $this->assertSame(1, $result['startColumnIndex']);
        $this->assertSame(2, $result['endColumnIndex']);

        // A1:A1 → startRowIndex=0, endRowIndex=1, startColumnIndex=0, endColumnIndex=1
        $result = $client->parseA1Range($creds, 'test-spreadsheet', 'Sheet1!A1:A1');
        $this->assertSame(0, $result['startRowIndex']);
        $this->assertSame(1, $result['endRowIndex']);
        $this->assertSame(0, $result['startColumnIndex']);
        $this->assertSame(1, $result['endColumnIndex']);

        // Z100:AA200 → large range test
        $result = $client->parseA1Range($creds, 'test-spreadsheet', 'Sheet1!Z100:AA200');
        $this->assertSame(99, $result['startRowIndex']); // 100-1
        $this->assertSame(200, $result['endRowIndex']); // exclusive
        $this->assertSame(25, $result['startColumnIndex']); // Z=26th column, index 25
        $this->assertSame(27, $result['endColumnIndex']); // AA=27th column, index 26, +1 = 27
    }

    // ------------------------------------------------------------------
    // 3. Test unqualified range selects FIRST sheet, not last
    // ------------------------------------------------------------------
    public function test_parse_a1_range_without_sheet_name_selects_first_sheet(): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->setSpreadsheetId('multi-sheet-spreadsheet');
        $spreadsheet->setProperties(new SpreadsheetProperties(['title' => 'Test Spreadsheet']));

        // Create multiple sheets
        $s1p = new SheetProperties();
        $s1p->setSheetId(100);
        $s1p->setTitle('FirstSheet');
        $s1 = new Sheet();
        $s1->setProperties($s1p);

        $s2p = new SheetProperties();
        $s2p->setSheetId(200);
        $s2p->setTitle('SecondSheet');
        $s2 = new Sheet();
        $s2->setProperties($s2p);

        $s3p = new SheetProperties();
        $s3p->setSheetId(300);
        $s3p->setTitle('ThirdSheet');
        $s3 = new Sheet();
        $s3->setProperties($s3p);

        $spreadsheet->setSheets([$s1, $s2, $s3]);

        $resource = Mockery::mock();
        $resource->shouldReceive('get')->andReturn($spreadsheet);

        $service = Mockery::mock(GoogleSheetsService::class);
        $service->spreadsheets = $resource;

        $client = new class($service) extends GoogleSheetsClient {
            private GoogleSheetsService $service;
            public function __construct(GoogleSheetsService $service) { $this->service = $service; }
            protected function createService(ResolvedGoogleCredentials $credentials): GoogleSheetsService { return $this->service; }
        };

        $creds = new ResolvedGoogleCredentials('access', 'refresh', null);

        // Unqualified range should select FIRST sheet (sheetId=100), not last
        $result = $client->parseA1Range($creds, 'multi-sheet-spreadsheet', 'A1:B10');
        $this->assertSame(100, $result['sheetId']); // First sheet, not 300 (last)
        $this->assertSame(0, $result['startRowIndex']);
        $this->assertSame(10, $result['endRowIndex']);
        $this->assertSame(0, $result['startColumnIndex']);
        $this->assertSame(2, $result['endColumnIndex']);
    }

    // ------------------------------------------------------------------
    // 4. Test empty sheets list throws appropriate error
    // ------------------------------------------------------------------
    public function test_parse_a1_range_with_empty_sheets_list_throws_error(): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->setSpreadsheetId('empty-spreadsheet');
        $spreadsheet->setProperties(new SpreadsheetProperties(['title' => 'Test Spreadsheet']));
        $spreadsheet->setSheets([]); // Empty sheets list

        $resource = Mockery::mock();
        $resource->shouldReceive('get')->andReturn($spreadsheet);

        $service = Mockery::mock(GoogleSheetsService::class);
        $service->spreadsheets = $resource;

        $client = new class($service) extends GoogleSheetsClient {
            private GoogleSheetsService $service;
            public function __construct(GoogleSheetsService $service) { $this->service = $service; }
            protected function createService(ResolvedGoogleCredentials $credentials): GoogleSheetsService { return $this->service; }
        };

        $creds = new ResolvedGoogleCredentials('access', 'refresh', null);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Spreadsheet has no sheets.');
        $client->parseA1Range($creds, 'empty-spreadsheet', 'A1:B10');
    }

    // ------------------------------------------------------------------
    // 5. Test qualified range with non-existent sheet throws error
    // ------------------------------------------------------------------
    public function test_parse_a1_range_with_nonexistent_sheet_throws_error(): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->setSpreadsheetId('test-spreadsheet');
        $spreadsheet->setProperties(new SpreadsheetProperties(['title' => 'Test Spreadsheet']));

        $s1p = new SheetProperties();
        $s1p->setSheetId(0);
        $s1p->setTitle('Sheet1');
        $s1 = new Sheet();
        $s1->setProperties($s1p);
        $spreadsheet->setSheets([$s1]);

        $resource = Mockery::mock();
        $resource->shouldReceive('get')->andReturn($spreadsheet);

        $service = Mockery::mock(GoogleSheetsService::class);
        $service->spreadsheets = $resource;

        $client = new class($service) extends GoogleSheetsClient {
            private GoogleSheetsService $service;
            public function __construct(GoogleSheetsService $service) { $this->service = $service; }
            protected function createService(ResolvedGoogleCredentials $credentials): GoogleSheetsService { return $this->service; }
        };

        $creds = new ResolvedGoogleCredentials('access', 'refresh', null);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Sheet 'NonExistent' not found in spreadsheet.");
        $client->parseA1Range($creds, 'test-spreadsheet', 'NonExistent!A1:B10');
    }

    // ------------------------------------------------------------------
    // 6. Real workflow engine resolves trigger.row.email
    // ------------------------------------------------------------------
    public function test_real_workflow_engine_resolves_trigger_row_email_template(): void
    {
        $user = User::factory()->create();
        $workflow = WorkflowModel::create(['user_id' => $user->id, 'name' => 'Test', 'status' => 'active']);
        WorkflowStepModel::create([
            'workflow_id' => $workflow->id,
            'position' => 1,
            'integration_key' => 'google.gmail',
            'action_key' => 'send_email',
            'config' => [
                'to' => '{{ trigger.row.email }}',
                'subject' => 'Hello {{ trigger.row.name }}',
                'body' => 'Body',
            ],
        ]);

        $this->mock(GoogleCredentialsResolver::class, function ($mock) {
            $mock->shouldReceive('resolve')->andReturn(
                new ResolvedGoogleCredentials('access', 'refresh', new DateTimeImmutable('+1 hour'))
            );
        });

        $capturedArgs = null;
        $this->mock(GmailEmailSender::class, function ($mock) use (&$capturedArgs) {
            $mock->shouldReceive('send')
                ->once()
                ->andReturnUsing(function (...$args) use (&$capturedArgs) {
                    $capturedArgs = $args;
                    return 'msg-id';
                });
        });

        // Execute the REAL workflow engine directly with a Sheets-shaped payload.
        /** @var RunWorkflowAction $runWorkflow */
        $runWorkflow = $this->app->make(RunWorkflowAction::class);
        $runWorkflow->execute(new RunWorkflowInput(
            userId: $user->id,
            workflowId: (int) $workflow->id,
            triggerPayload: [
                'row' => ['email' => 'target@example.com', 'name' => 'Jane'],
            ],
            idempotencyKey: 'direct-workflow-test',
            triggerSource: 'poll',
        ));

        $this->assertNotNull($capturedArgs, 'GmailEmailSender::send() was never invoked.');
        $this->assertContains('target@example.com', $capturedArgs, 'The workflow engine did not resolve {{ trigger.row.email }}.');
        $this->assertContains('Hello Jane', $capturedArgs, 'The workflow engine did not resolve Hello {{ trigger.row.name }}.');
    }

    // ------------------------------------------------------------------
    // 7. Idempotency with fresh strategy per poll
    // ------------------------------------------------------------------
    public function test_idempotency_with_fresh_strategy_per_poll(): void
    {
        $user = User::factory()->create();
        $workflow = WorkflowModel::create(['user_id' => $user->id, 'name' => 'Test', 'status' => 'active']);
        $trigger = WorkflowTriggerModel::create([
            'workflow_id' => $workflow->id,
            'integration_key' => 'google.sheets',
            'trigger_key' => 'spreadsheet_changed',
            'strategy' => 'poll',
            'config' => ['spreadsheet_id' => 'sheet-1'],
            'runtime_state' => ['page_token' => 'token-1'],
        ]);

        $this->mock(GoogleCredentialsResolver::class, function ($mock) {
            $mock->shouldReceive('resolve')->andReturn(
                new ResolvedGoogleCredentials('access', 'refresh', new DateTimeImmutable('+1 hour'))
            );
        });

        $makeChange = fn (string $time) => [
            'file_id' => 'sheet-1',
            'removed' => false,
            'change_type' => 'file',
            'change_time' => $time,
            'file' => ['id' => 'sheet-1', 'modified_time' => null, 'parents' => []],
        ];

        // Poll 1: change at T1
        $this->mock(GoogleDriveClient::class, function ($mock) use ($makeChange) {
            $mock->shouldReceive('listChanges')->once()->andReturn([
                'changes' => [$makeChange('2026-01-01T10:00:00Z')],
                'new_start_page_token' => 'token-2',
                'next_page_token' => null,
            ]);
        });

        $result1 = $this->freshStrategy()->process(
            $this->loadWorkflow($workflow), $this->loadTrigger($trigger), new DateTimeImmutable
        );
        $this->assertSame(1, $result1->executionCount);

        // Poll 2: DIFFERENT change at T2 — must fire.
        $this->mock(GoogleDriveClient::class, function ($mock) use ($makeChange) {
            $mock->shouldReceive('listChanges')->once()->andReturn([
                'changes' => [$makeChange('2026-01-01T10:05:00Z')],
                'new_start_page_token' => 'token-3',
                'next_page_token' => null,
            ]);
        });

        $result2 = $this->freshStrategy()->process(
            $this->loadWorkflow($workflow), $this->loadTrigger($trigger), new DateTimeImmutable
        );
        $this->assertSame(1, $result2->executionCount);
        $this->assertDatabaseCount('executions', 2);

        // Poll 3: IDENTICAL change at T2 — must be suppressed.
        $this->mock(GoogleDriveClient::class, function ($mock) use ($makeChange) {
            $mock->shouldReceive('listChanges')->once()->andReturn([
                'changes' => [$makeChange('2026-01-01T10:05:00Z')],
                'new_start_page_token' => 'token-4',
                'next_page_token' => null,
            ]);
        });

        $result3 = $this->freshStrategy()->process(
            $this->loadWorkflow($workflow), $this->loadTrigger($trigger), new DateTimeImmutable
        );
        $this->assertSame(0, $result3->executionCount);
        $this->assertDatabaseCount('executions', 2);
    }

    // ------------------------------------------------------------------
    // 8. Real Drive SDK mapping
    // ------------------------------------------------------------------
    public function test_real_google_drive_client_mapping(): void
    {
        $sdkFile = new DriveFile();
        $sdkFile->setId('sheet-1');
        $sdkFile->setName('My Sheet');
        $sdkFile->setModifiedTime('2026-01-01T10:00:00Z');
        $sdkFile->setCreatedTime('2025-12-01T10:00:00Z');
        $sdkFile->setParents(['folder-1']);

        $sdkChange = new Change();
        $sdkChange->setFileId('sheet-1');
        $sdkChange->setRemoved(false);
        $sdkChange->setFile($sdkFile);
        $sdkChange->setChangeType('file');
        $sdkChange->setTime('2026-01-01T10:00:05Z');

        $sdkResponse = new ChangeList();
        $sdkResponse->setChanges([$sdkChange]);
        $sdkResponse->setNewStartPageToken('token-2');

        $mockResource = Mockery::mock();
        $mockResource->shouldReceive('listChanges')->once()->andReturn($sdkResponse);

        $mockService = Mockery::mock(GoogleDriveService::class);
        $mockService->changes = $mockResource;

        $client = new class($mockService) extends GoogleDriveClient {
            private GoogleDriveService $service;
            public function __construct(GoogleDriveService $service) { $this->service = $service; }
            protected function createService(ResolvedGoogleCredentials $credentials): GoogleDriveService { return $this->service; }
        };

        $result = $client->listChanges(new ResolvedGoogleCredentials('access', 'refresh', null), 'token-1');
        $this->assertSame('2026-01-01T10:00:00Z', $result['changes'][0]['file']['modified_time']);
        $this->assertSame('2026-01-01T10:00:05Z', $result['changes'][0]['change_time']);
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------
    private function freshStrategy(): GoogleSheetsPollStrategy
    {
        return $this->app->make(GoogleSheetsPollStrategy::class);
    }

    private function loadWorkflow(WorkflowModel $model): \App\Modules\Automation\Core\Entities\Workflow
    {
        $repo = new \App\Modules\Automation\Infrastructure\Repositories\EloquentWorkflowRepository;
        return $repo->findForUser((int) $model->user_id, (int) $model->id);
    }

    private function loadTrigger(WorkflowTriggerModel $model): \App\Modules\Automation\Core\Entities\WorkflowTrigger
    {
        $repo = new \App\Modules\Automation\Infrastructure\Repositories\EloquentWorkflowRepository;
        return $repo->findTriggerForWorkflow((int) $model->workflow_id);
    }
}
