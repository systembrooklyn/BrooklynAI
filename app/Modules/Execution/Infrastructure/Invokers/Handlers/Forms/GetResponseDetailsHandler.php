<?php

namespace App\Modules\Execution\Infrastructure\Invokers\Handlers\Forms;

use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Execution\Core\Contracts\ActionHandler;
use App\Modules\Execution\Core\Exceptions\ActionInvocationFailed;
use App\Modules\Integrations\Infrastructure\Google\Forms\GoogleFormsClient;

final class GetResponseDetailsHandler implements ActionHandler
{
    public function __construct(
        private readonly GoogleCredentialsResolver $credentials,
        private readonly GoogleFormsClient $forms,
    ) {}

    public function handle(int $userId, ?int $connectionId, array $resolvedConfig): array
    {
        $formId = $resolvedConfig['form_id'] ?? null;
        $responseId = $resolvedConfig['response_id'] ?? null;

        if (! is_string($formId) || trim($formId) === '') {
            throw ActionInvocationFailed::forInvalidConfig('form_id');
        }

        if (! is_string($responseId) || trim($responseId) === '') {
            throw ActionInvocationFailed::forInvalidConfig('response_id');
        }

        $creds = $this->credentials->resolve($userId, $connectionId);

        return $this->forms->getResponse($creds, trim($formId), trim($responseId));
    }
}
