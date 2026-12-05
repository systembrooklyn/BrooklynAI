<?php

namespace App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets;

use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Execution\Core\Contracts\ActionHandler;
use App\Modules\Execution\Core\Exceptions\ActionInvocationFailed;
use App\Modules\Integrations\Infrastructure\Google\Sheets\GoogleSheetsClient;

final class DeleteRowsHandler implements ActionHandler
{
    public function __construct(
        private readonly GoogleCredentialsResolver $credentials,
        private readonly GoogleSheetsClient $client,
    ) {}

    public function handle(int $userId, ?int $connectionId, array $resolvedConfig): array
    {
        $spreadsheetId = $resolvedConfig['spreadsheet_id'] ?? null;
        $sheetId = $resolvedConfig['sheet_id'] ?? null;
        $startIndex = $resolvedConfig['start_index'] ?? null;
        $endIndex = $resolvedConfig['end_index'] ?? null;

        if (! is_string($spreadsheetId) || $spreadsheetId === '') {
            throw ActionInvocationFailed::forInvalidConfig('spreadsheet_id');
        }
        if (! is_numeric($sheetId)) {
            throw ActionInvocationFailed::forInvalidConfig('sheet_id');
        }
        if (! is_numeric($startIndex) || ! is_numeric($endIndex)) {
            throw ActionInvocationFailed::forInvalidConfig('start_index/end_index');
        }

        $creds = $this->credentials->resolve($userId, $connectionId);
        $requests = [[
            'deleteDimension' => [
                'range' => [
                    'sheetId' => (int) $sheetId,
                    'dimension' => 'ROWS',
                    'startIndex' => (int) $startIndex,
                    'endIndex' => (int) $endIndex,
                ]
            ]
        ]];

        return $this->client->batchUpdate($creds, $spreadsheetId, $requests);
    }
}
