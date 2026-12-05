<?php

namespace App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets;

use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Execution\Core\Contracts\ActionHandler;
use App\Modules\Execution\Core\Exceptions\ActionInvocationFailed;
use App\Modules\Integrations\Infrastructure\Google\Sheets\GoogleSheetsClient;

final class GetRowDetailsHandler implements ActionHandler
{
    public function __construct(
        private readonly GoogleCredentialsResolver $credentials,
        private readonly GoogleSheetsClient $client,
    ) {}

    public function handle(int $userId, ?int $connectionId, array $resolvedConfig): array
    {
        $spreadsheetId = $resolvedConfig['spreadsheet_id'] ?? null;
        $sheetName = $resolvedConfig['sheet_name'] ?? null;
        $rowIndex = $resolvedConfig['row_index'] ?? null;

        if (! is_string($spreadsheetId) || $spreadsheetId === '') {
            throw ActionInvocationFailed::forInvalidConfig('spreadsheet_id');
        }
        if (! is_string($sheetName) || $sheetName === '') {
            throw ActionInvocationFailed::forInvalidConfig('sheet_name');
        }
        if (! is_numeric($rowIndex) || $rowIndex < 1) {
            throw ActionInvocationFailed::forInvalidConfig('row_index');
        }

        $range = "{$sheetName}!A{$rowIndex}:Z{$rowIndex}";
        $creds = $this->credentials->resolve($userId, $connectionId);
        $values = $this->client->getValues($creds, $spreadsheetId, $range);

        return ['row' => $values[0] ?? []];
    }
}
