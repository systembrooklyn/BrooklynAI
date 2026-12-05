<?php

namespace App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets;

use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Execution\Core\Contracts\ActionHandler;
use App\Modules\Execution\Core\Exceptions\ActionInvocationFailed;
use App\Modules\Integrations\Infrastructure\Google\Sheets\GoogleSheetsClient;

final class RenameSheetHandler implements ActionHandler
{
    public function __construct(
        private readonly GoogleCredentialsResolver $credentials,
        private readonly GoogleSheetsClient $client,
    ) {}

    public function handle(int $userId, ?int $connectionId, array $resolvedConfig): array
    {
        $spreadsheetId = $resolvedConfig['spreadsheet_id'] ?? null;
        $sheetId = $resolvedConfig['sheet_id'] ?? null;
        $newTitle = $resolvedConfig['new_title'] ?? null;

        if (! is_string($spreadsheetId) || $spreadsheetId === '') {
            throw ActionInvocationFailed::forInvalidConfig('spreadsheet_id');
        }
        if (! is_numeric($sheetId)) {
            throw ActionInvocationFailed::forInvalidConfig('sheet_id');
        }
        if (! is_string($newTitle) || $newTitle === '') {
            throw ActionInvocationFailed::forInvalidConfig('new_title');
        }

        $creds = $this->credentials->resolve($userId, $connectionId);
        $requests = [[
            'updateSheetProperties' => [
                'properties' => ['sheetId' => (int) $sheetId, 'title' => $newTitle],
                'fields' => 'title'
            ]
        ]];

        return $this->client->batchUpdate($creds, $spreadsheetId, $requests);
    }
}
