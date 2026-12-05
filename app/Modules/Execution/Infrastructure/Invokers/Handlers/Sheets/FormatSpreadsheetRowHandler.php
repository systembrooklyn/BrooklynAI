<?php

namespace App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets;

use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Execution\Core\Contracts\ActionHandler;
use App\Modules\Execution\Core\Exceptions\ActionInvocationFailed;
use App\Modules\Integrations\Infrastructure\Google\Sheets\GoogleSheetsClient;

final class FormatSpreadsheetRowHandler implements ActionHandler
{
    public function __construct(
        private readonly GoogleCredentialsResolver $credentials,
        private readonly GoogleSheetsClient $client,
    ) {}

    public function handle(int $userId, ?int $connectionId, array $resolvedConfig): array
    {
        $spreadsheetId = $resolvedConfig['spreadsheet_id'] ?? null;
        $sheetId = $resolvedConfig['sheet_id'] ?? null;
        $startRow = $resolvedConfig['start_row'] ?? null;
        $endRow = $resolvedConfig['end_row'] ?? null;
        $formatRaw = $resolvedConfig['format'] ?? null;

        if (! is_string($spreadsheetId) || $spreadsheetId === '') {
            throw ActionInvocationFailed::forInvalidConfig('spreadsheet_id');
        }
        if (! is_numeric($sheetId) || ! is_numeric($startRow) || ! is_numeric($endRow)) {
            throw ActionInvocationFailed::forInvalidConfig('sheet_id/start_row/end_row');
        }
        if (! is_string($formatRaw) || $formatRaw === '') {
            throw ActionInvocationFailed::forInvalidConfig('format');
        }

        $format = json_decode($formatRaw, true);
        if (! is_array($format)) {
            throw ActionInvocationFailed::forInvalidConfig('format');
        }

        $creds = $this->credentials->resolve($userId, $connectionId);
        $requests = [[
            'repeatCell' => [
                'range' => [
                    'sheetId' => (int) $sheetId,
                    'startRowIndex' => (int) $startRow,
                    'endRowIndex' => (int) $endRow,
                ],
                'cell' => ['userEnteredFormat' => $format],
                'fields' => 'userEnteredFormat'
            ]
        ]];

        return $this->client->batchUpdate($creds, $spreadsheetId, $requests);
    }
}
