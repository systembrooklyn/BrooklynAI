<?php

namespace App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets;

use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Execution\Core\Contracts\ActionHandler;
use App\Modules\Execution\Core\Exceptions\ActionInvocationFailed;
use App\Modules\Integrations\Infrastructure\Google\Sheets\GoogleSheetsClient;

final class CreateSpreadsheetHandler implements ActionHandler
{
    public function __construct(
        private readonly GoogleCredentialsResolver $credentials,
        private readonly GoogleSheetsClient $client,
    ) {}

    public function handle(int $userId, ?int $connectionId, array $resolvedConfig): array
    {
        $title = $resolvedConfig['title'] ?? null;

        if (! is_string($title) || $title === '') {
            throw ActionInvocationFailed::forInvalidConfig('title');
        }

        $creds = $this->credentials->resolve($userId, $connectionId);
        $result = $this->client->createSpreadsheet($creds, $title);

        return [
            'spreadsheet_id' => $result['spreadsheet_id'],
            'spreadsheet_url' => $result['spreadsheet_url'],
            'title' => $result['title'],
        ];
    }
}
