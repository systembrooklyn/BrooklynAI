<?php

namespace App\Modules\Execution\Infrastructure\Invokers\Handlers\Forms;

use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Execution\Core\Contracts\ActionHandler;
use App\Modules\Execution\Core\Exceptions\ActionInvocationFailed;
use App\Modules\Integrations\Infrastructure\Google\Forms\GoogleFormsClient;

final class ReadFormResponsesHandler implements ActionHandler
{
    public function __construct(
        private readonly GoogleCredentialsResolver $credentials,
        private readonly GoogleFormsClient $forms,
    ) {}

    public function handle(int $userId, ?int $connectionId, array $resolvedConfig): array
    {
        $formId = $resolvedConfig['form_id'] ?? null;

        if (! is_string($formId) || trim($formId) === '') {
            throw ActionInvocationFailed::forInvalidConfig('form_id');
        }

        $pageSize = (int) ($resolvedConfig['page_size'] ?? 50);
        $pageSize = max(1, min($pageSize, 5000));

        $pageToken = $resolvedConfig['page_token'] ?? null;
        $pageToken = is_string($pageToken) && $pageToken !== '' ? $pageToken : null;

        $creds = $this->credentials->resolve($userId, $connectionId);

        return $this->forms->listResponses($creds, trim($formId), null, $pageSize, $pageToken);
    }
}
