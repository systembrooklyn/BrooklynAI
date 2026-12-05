<?php

namespace App\Modules\Execution\Infrastructure\Invokers\Handlers\Sheets;

use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Execution\Core\Contracts\ActionHandler;
use App\Modules\Execution\Core\Exceptions\ActionInvocationFailed;
use App\Modules\Integrations\Infrastructure\Google\Sheets\GoogleSheetsClient;

final class AddConditionalFormattingRuleHandler implements ActionHandler
{
    public function __construct(
        private readonly GoogleCredentialsResolver $credentials,
        private readonly GoogleSheetsClient $client,
    ) {}

    public function handle(int $userId, ?int $connectionId, array $resolvedConfig): array
    {
        $spreadsheetId = $resolvedConfig['spreadsheet_id'] ?? null;
        $ruleRaw = $resolvedConfig['rule'] ?? null;

        if (! is_string($spreadsheetId) || $spreadsheetId === '') {
            throw ActionInvocationFailed::forInvalidConfig('spreadsheet_id');
        }
        if (! is_string($ruleRaw) || $ruleRaw === '') {
            throw ActionInvocationFailed::forInvalidConfig('rule');
        }

        $rule = json_decode($ruleRaw, true);
        if (! is_array($rule)) {
            throw ActionInvocationFailed::forInvalidConfig('rule');
        }

        $creds = $this->credentials->resolve($userId, $connectionId);
        $requests = [['addConditionalFormatRule' => ['rule' => $rule]]];

        return $this->client->batchUpdate($creds, $spreadsheetId, $requests);
    }
}
