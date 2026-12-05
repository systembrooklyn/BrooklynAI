<?php

namespace Tests\Feature\Execution\Sheets;

use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Connections\Core\ValueObjects\ResolvedGoogleCredentials;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets\UpdateSpreadsheetRowHandler;
use App\Modules\Integrations\Infrastructure\Google\Sheets\GoogleSheetsClient;
use DateTimeImmutable;
use Mockery;
use Tests\TestCase;

final class UpdateSpreadsheetRowHandlerTest extends TestCase
{
    public function test_preserves_numeric_boolean_and_string_value_types(): void
    {
        $credsResolver = Mockery::mock(GoogleCredentialsResolver::class);
        $credsResolver->shouldReceive('resolve')->andReturn(
            new ResolvedGoogleCredentials('access', 'refresh', new DateTimeImmutable('+1 hour'))
        );

        $client = Mockery::mock(GoogleSheetsClient::class);
        $client->shouldReceive('parseA1Range')->once()->andReturn([
            'sheetId' => 0, 'startRowIndex' => 0, 'endRowIndex' => 1, 'startColumnIndex' => 0, 'endColumnIndex' => 5,
        ]);

        $capturedRequests = null;
        $client->shouldReceive('batchUpdate')
            ->once()
            ->andReturnUsing(function ($c, $sid, $requests) use (&$capturedRequests) {
                $capturedRequests = $requests;
                return ['spreadsheet_id' => $sid];
            });

        $handler = new UpdateSpreadsheetRowHandler($credsResolver, $client);
        $handler->handle(1, null, [
            'spreadsheet_id' => 'sid',
            'range' => 'Sheet1!A1:E1',
            'values' => json_encode([42, 3.14, 'hello', true, false]),
        ]);

        $values = $capturedRequests[0]['updateCells']['rows'][0]['values'];

        $this->assertSame(['numberValue' => 42], $values[0]['userEnteredValue']);
        $this->assertSame(['numberValue' => 3.14], $values[1]['userEnteredValue']);
        $this->assertSame(['stringValue' => 'hello'], $values[2]['userEnteredValue']);
        $this->assertSame(['boolValue' => true], $values[3]['userEnteredValue']);
        $this->assertSame(['boolValue' => false], $values[4]['userEnteredValue']);
    }
}
