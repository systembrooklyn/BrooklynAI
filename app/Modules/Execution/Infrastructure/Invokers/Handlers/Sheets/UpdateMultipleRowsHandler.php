<?php

namespace App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets;

use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Execution\Core\Contracts\ActionHandler;
use App\Modules\Execution\Core\Exceptions\ActionInvocationFailed;
use App\Modules\Integrations\Infrastructure\Google\Sheets\GoogleSheetsClient;

final class UpdateMultipleRowsHandler implements ActionHandler
{
    public function __construct(
        private readonly GoogleCredentialsResolver $credentials,
        private readonly GoogleSheetsClient $client,
    ) {}

    public function handle(int $userId, ?int $connectionId, array $resolvedConfig): array
    {
        $spreadsheetId = $resolvedConfig['spreadsheet_id'] ?? null;
        $dataRaw = $resolvedConfig['data'] ?? null;

        if (! is_string($spreadsheetId) || $spreadsheetId === '') {
            throw ActionInvocationFailed::forInvalidConfig('spreadsheet_id');
        }
        if (! is_string($dataRaw) || $dataRaw === '') {
            throw ActionInvocationFailed::forInvalidConfig('data');
        }

        $data = json_decode($dataRaw, true);
        if (! is_array($data)) {
            throw ActionInvocationFailed::forInvalidConfig('data');
        }

        $creds = $this->credentials->resolve($userId, $connectionId);

        $requests = [];
        foreach ($data as $item) {
            if (! isset($item['range']) || ! isset($item['values'])) {
                continue;
            }

            $gridRange = $this->client->parseA1Range($creds, $spreadsheetId, $item['range']);

            $requests[] = [
                'updateCells' => [
                    'range' => $gridRange,
                    'rows' => array_map(
                        fn ($row) => ['values' => array_map(
                            fn ($v) => ['userEnteredValue' => $this->buildExtendedValue($v)],
                            $row,
                        )],
                        $item['values'],
                    ),
                    'fields' => 'userEnteredValue',
                ],
            ];
        }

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
