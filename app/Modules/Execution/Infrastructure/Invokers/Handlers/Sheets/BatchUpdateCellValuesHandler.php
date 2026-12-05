<?php

namespace App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets;

use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Execution\Core\Contracts\ActionHandler;
use App\Modules\Execution\Core\Exceptions\ActionInvocationFailed;
use App\Modules\Integrations\Infrastructure\Google\Sheets\GoogleSheetsClient;

final class BatchUpdateCellValuesHandler implements ActionHandler
{
    public function __construct(
        private readonly GoogleCredentialsResolver $credentials,
        private readonly GoogleSheetsClient $client,
    ) {}

    public function handle(int $userId, ?int $connectionId, array $resolvedConfig): array
    {
        $spreadsheetId = $resolvedConfig['spreadsheet_id'] ?? null;
        $requestsRaw = $resolvedConfig['requests'] ?? null;

        if (! is_string($spreadsheetId) || $spreadsheetId === '') {
            throw ActionInvocationFailed::forInvalidConfig('spreadsheet_id');
        }
        if (! is_string($requestsRaw) || $requestsRaw === '') {
            throw ActionInvocationFailed::forInvalidConfig('requests');
        }

        $requests = json_decode($requestsRaw, true);
        if (! is_array($requests)) {
            throw ActionInvocationFailed::forInvalidConfig('requests');
        }

        $creds = $this->credentials->resolve($userId, $connectionId);
        return $this->client->batchUpdate($creds, $spreadsheetId, $requests);
    }
}
