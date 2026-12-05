<?php

namespace App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets;

use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Execution\Core\Contracts\ActionHandler;
use App\Modules\Execution\Core\Exceptions\ActionInvocationFailed;
use App\Modules\Integrations\Infrastructure\Google\Sheets\GoogleSheetsClient;

final class CreateSpreadsheetFromTemplateHandler implements ActionHandler
{
    public function __construct(
        private readonly GoogleCredentialsResolver $credentials,
        private readonly GoogleSheetsClient $client,
    ) {}

    public function handle(int $userId, ?int $connectionId, array $resolvedConfig): array
    {
        $templateId = $resolvedConfig['template_spreadsheet_id'] ?? null;
        $newTitle = $resolvedConfig['new_title'] ?? null;

        if (! is_string($templateId) || $templateId === '') {
            throw ActionInvocationFailed::forInvalidConfig('template_spreadsheet_id');
        }
        if (! is_string($newTitle) || $newTitle === '') {
            throw ActionInvocationFailed::forInvalidConfig('new_title');
        }

        $creds = $this->credentials->resolve($userId, $connectionId);
        $copied = $this->client->copyFile($creds, $templateId, $newTitle);

        return [
            'spreadsheet_id' => $copied['file_id'],
            'spreadsheet_url' => $copied['web_view_link'],
            'title' => $newTitle,
        ];
    }
}
