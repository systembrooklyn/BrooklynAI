<?php

namespace App\Modules\Execution\Infrastructure\Invokers\Handlers\Forms;

use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Execution\Core\Contracts\ActionHandler;
use App\Modules\Execution\Core\Exceptions\ActionInvocationFailed;
use App\Modules\Integrations\Infrastructure\Google\Forms\GoogleFormsClient;

final class UpdateFormHandler implements ActionHandler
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

        $title = isset($resolvedConfig['title']) && is_string($resolvedConfig['title'])
            ? trim($resolvedConfig['title'])
            : '';
        $description = isset($resolvedConfig['description']) && is_string($resolvedConfig['description'])
            ? trim($resolvedConfig['description'])
            : '';
        $questions = $this->questions($resolvedConfig['questions'] ?? null);

        if ($title === '' && $description === '' && $questions === []) {
            throw ActionInvocationFailed::forInvalidConfig('title');
        }

        $requests = [];

        if ($title !== '' || $description !== '') {
            $info = [];
            $mask = [];
            if ($title !== '') {
                $info['title'] = $title;
                $mask[] = 'title';
            }
            if ($description !== '') {
                $info['description'] = $description;
                $mask[] = 'description';
            }

            $requests[] = [
                'updateFormInfo' => [
                    'info' => $info,
                    'updateMask' => implode(',', $mask),
                ],
            ];
        }

        foreach ($questions as $question) {
            if (! is_array($question) || ! isset($question['title']) || trim((string) $question['title']) === '') {
                throw ActionInvocationFailed::forInvalidConfig('questions');
            }

            // No location: the Forms API appends at the end, in request
            // order, which keeps multi-question adds deterministic.
            $requests[] = [
                'createItem' => [
                    'item' => [
                        'title' => (string) $question['title'],
                        'description' => isset($question['description']) ? (string) $question['description'] : null,
                        'question' => $question,
                    ],
                ],
            ];
        }

        $creds = $this->credentials->resolve($userId, $connectionId);

        return $this->forms->batchUpdate($creds, trim($formId), $requests);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function questions(mixed $value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);

            return is_array($decoded) ? array_values($decoded) : [];
        }

        return is_array($value) ? array_values($value) : [];
    }
}
