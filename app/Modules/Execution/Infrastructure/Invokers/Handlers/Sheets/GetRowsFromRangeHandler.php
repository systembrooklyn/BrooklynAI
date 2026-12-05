<?php

namespace App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets;

use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Execution\Core\Contracts\ActionHandler;
use App\Modules\Execution\Core\Exceptions\ActionInvocationFailed;
use App\Modules\Integrations\Infrastructure\Google\Sheets\GoogleSheetsClient;

final class GetRowsFromRangeHandler implements ActionHandler
{
    public function __construct(
        private readonly GoogleCredentialsResolver $credentials,
        private readonly GoogleSheetsClient $client,
    ) {}

    public function handle(int $userId, ?int $connectionId, array $resolvedConfig): array
    {
        $spreadsheetId = $resolvedConfig['spreadsheet_id'] ?? null;
        $rangesRaw = $resolvedConfig['ranges'] ?? null;

        if (! is_string($spreadsheetId) || $spreadsheetId === '') {
            throw ActionInvocationFailed::forInvalidConfig('spreadsheet_id');
        }
        if (! is_string($rangesRaw) || $rangesRaw === '') {
            throw ActionInvocationFailed::forInvalidConfig('ranges');
        }

        $ranges = json_decode($rangesRaw, true);
        if (! is_array($ranges)) {
            throw ActionInvocationFailed::forInvalidConfig('ranges');
        }

        $creds = $this->credentials->resolve($userId, $connectionId);
        // For simplicity, loop through ranges since client doesn't have batchGet implemented yet
        $results = [];
        foreach ($ranges as $range) {
            $results[$range] = $this->client->getValues($creds, $spreadsheetId, $range);
        }

        return ['data' => $results];
    }
}
