<?php

namespace App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets;

use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Execution\Core\Contracts\ActionHandler;
use App\Modules\Execution\Core\Exceptions\ActionInvocationFailed;
use App\Modules\Integrations\Infrastructure\Google\Sheets\GoogleSheetsClient;

final class CopySheetToSpreadsheetHandler implements ActionHandler
{
    public function __construct(
        private readonly GoogleCredentialsResolver $credentials,
        private readonly GoogleSheetsClient $client,
    ) {}

    public function handle(int $userId, ?int $connectionId, array $resolvedConfig): array
    {
        $sourceId = $resolvedConfig['source_spreadsheet_id'] ?? null;
        $sheetId = $resolvedConfig['sheet_id'] ?? null;
        $destId = $resolvedConfig['destination_spreadsheet_id'] ?? null;

        if (! is_string($sourceId) || $sourceId === '') {
            throw ActionInvocationFailed::forInvalidConfig('source_spreadsheet_id');
        }
        if (! is_numeric($sheetId)) {
            throw ActionInvocationFailed::forInvalidConfig('sheet_id');
        }
        if (! is_string($destId) || $destId === '') {
            throw ActionInvocationFailed::forInvalidConfig('destination_spreadsheet_id');
        }

        $creds = $this->credentials->resolve($userId, $connectionId);
        return $this->client->copySheetTo($creds, $sourceId, (int) $sheetId, $destId);
    }
}
