<?php

namespace App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets;

use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Execution\Core\Contracts\ActionHandler;
use App\Modules\Execution\Core\Exceptions\ActionInvocationFailed;
use App\Modules\Integrations\Infrastructure\Google\Sheets\GoogleSheetsClient;

final class LookupSpreadsheetRowsHandler implements ActionHandler
{
    public function __construct(
        private readonly GoogleCredentialsResolver $credentials,
        private readonly GoogleSheetsClient $client,
    ) {}

    public function handle(int $userId, ?int $connectionId, array $resolvedConfig): array
    {
        $spreadsheetId = $resolvedConfig['spreadsheet_id'] ?? null;
        $range = $resolvedConfig['range'] ?? null;
        $columnIndex = $resolvedConfig['column_index'] ?? null;
        $value = $resolvedConfig['value'] ?? null;

        if (! is_string($spreadsheetId) || $spreadsheetId === '') {
            throw ActionInvocationFailed::forInvalidConfig('spreadsheet_id');
        }
        if (! is_string($range) || $range === '') {
            throw ActionInvocationFailed::forInvalidConfig('range');
        }
        if (! is_numeric($columnIndex)) {
            throw ActionInvocationFailed::forInvalidConfig('column_index');
        }
        if (! is_string($value)) {
            throw ActionInvocationFailed::forInvalidConfig('value');
        }

        $creds = $this->credentials->resolve($userId, $connectionId);
        $rows = $this->client->getValues($creds, $spreadsheetId, $range);

        $matched = [];
        foreach ($rows as $row) {
            if (isset($row[$columnIndex]) && $row[$columnIndex] == $value) {
                $matched[] = $row;
            }
        }

        return ['rows' => $matched];
    }
}
