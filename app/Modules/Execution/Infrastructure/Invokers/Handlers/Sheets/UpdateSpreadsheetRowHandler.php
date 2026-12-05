<?php

namespace App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets;

use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Execution\Core\Contracts\ActionHandler;
use App\Modules\Execution\Core\Exceptions\ActionInvocationFailed;
use App\Modules\Integrations\Infrastructure\Google\Sheets\GoogleSheetsClient;

final class UpdateSpreadsheetRowHandler implements ActionHandler
{
    public function __construct(
        private readonly GoogleCredentialsResolver $credentials,
        private readonly GoogleSheetsClient $client,
    ) {}

    public function handle(int $userId, ?int $connectionId, array $resolvedConfig): array
    {
        $spreadsheetId = $resolvedConfig['spreadsheet_id'] ?? null;
        $range = $resolvedConfig['range'] ?? null;
        $valuesRaw = $resolvedConfig['values'] ?? null;

        if (! is_string($spreadsheetId) || $spreadsheetId === '') {
            throw ActionInvocationFailed::forInvalidConfig('spreadsheet_id');
        }
        if (! is_string($range) || $range === '') {
            throw ActionInvocationFailed::forInvalidConfig('range');
        }
        if (! is_string($valuesRaw) || $valuesRaw === '') {
            throw ActionInvocationFailed::forInvalidConfig('values');
        }

        $values = json_decode($valuesRaw, true);
        if (! is_array($values)) {
            throw ActionInvocationFailed::forInvalidConfig('values');
        }

        $creds = $this->credentials->resolve($userId, $connectionId);
        $gridRange = $this->client->parseA1Range($creds, $spreadsheetId, $range);

        $requests = [[
            'updateCells' => [
                'range' => $gridRange,
                'rows' => [['values' => array_map(
                    fn ($v) => ['userEnteredValue' => $this->buildExtendedValue($v)],
                    $values,
                )]],
                'fields' => 'userEnteredValue',
            ],
        ]];

        return $this->client->batchUpdate($creds, $spreadsheetId, $requests);
    }

    private function buildExtendedValue(mixed $value): array
    {
        if (is_int($value) || is_float($value)) {
            return ['numberValue' => $value];
        }
        if (is_bool($value)) {
            return ['boolValue' => $value];
        }
        if ($value === null || $value === '') {
            return [];
        }

        return ['stringValue' => (string) $value];
    }
}
