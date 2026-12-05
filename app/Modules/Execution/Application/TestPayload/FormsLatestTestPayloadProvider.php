<?php

namespace App\Modules\Execution\Application\TestPayload;

use App\Modules\Automation\Core\Entities\WorkflowTrigger;
use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Execution\Application\Contracts\TestPayloadProvider;
use App\Modules\Execution\Application\DTOs\TestPayload;
use App\Modules\Execution\Application\Services\FormsTriggerPayloadBuilder;
use App\Modules\Execution\Core\Exceptions\TestDataUnavailableException;
use App\Modules\Execution\Core\Exceptions\TestRunNotPossibleException;
use App\Modules\Integrations\Infrastructure\Google\Forms\GoogleFormsClient;
use Throwable;

/**
 * Latest real form response as a test payload. Read-only: the poll
 * cursor is never read or written, so testing with the newest
 * response does not consume it for production polling.
 */
final class FormsLatestTestPayloadProvider implements TestPayloadProvider
{
    public function __construct(
        private readonly GoogleCredentialsResolver $credentials,
        private readonly GoogleFormsClient $formsClient,
        private readonly FormsTriggerPayloadBuilder $builder,
    ) {}

    public function supports(WorkflowTrigger $trigger): bool
    {
        return $trigger->integrationKey === 'google.forms'
            && $trigger->triggerKey === 'new_form_response';
    }

    public function latest(int $userId, WorkflowTrigger $trigger): TestPayload
    {
        $formId = $trigger->config['form_id'] ?? null;

        if (! is_string($formId) || trim($formId) === '') {
            throw TestRunNotPossibleException::triggerIncomplete('form');
        }

        $formId = trim($formId);
        $credentials = $this->credentials->resolve($userId, $trigger->connectionId);

        $page = $this->formsClient->listResponses($credentials, $formId, null, 50);
        $responses = is_array($page['responses'] ?? null) ? $page['responses'] : [];

        if ($responses === []) {
            throw TestDataUnavailableException::noData(
                $trigger->integrationKey,
                $trigger->triggerKey,
                'This form has no responses yet. Submit one response, or run the test with sample data.',
            );
        }

        // Newest first by submission time (ISO-8601 strings sort
        // chronologically); fall back to create_time.
        usort($responses, static function (array $a, array $b): int {
            $aTime = (string) ($a['last_submitted_time'] ?? $a['create_time'] ?? '');
            $bTime = (string) ($b['last_submitted_time'] ?? $b['create_time'] ?? '');

            return strcmp($bTime, $aTime);
        });

        $latest = $responses[0];
        $titles = $this->questionTitles($trigger, $credentials, $formId);

        $submitted = $latest['last_submitted_time'] ?? $latest['create_time'] ?? null;

        return new TestPayload(
            payload: $this->builder->build($formId, $latest, $titles),
            source: 'latest',
            sourceDetail: 'Latest form response'.(is_string($submitted) && $submitted !== '' ? ' submitted '.$submitted : ''),
        );
    }

    /**
     * Mirrors the poll strategy: editor-stored titles first, then a
     * best-effort getForm() call. Failures degrade to question ids.
     *
     * @return array<string, string>
     */
    private function questionTitles(WorkflowTrigger $trigger, mixed $credentials, string $formId): array
    {
        $config = $trigger->config ?? [];

        if (isset($config['question_titles']) && is_array($config['question_titles'])) {
            $titles = [];
            foreach ($config['question_titles'] as $questionId => $title) {
                if (is_string($title) && trim($title) !== '') {
                    $titles[(string) $questionId] = trim($title);
                }
            }
            if ($titles !== []) {
                return $titles;
            }
        }

        try {
            $form = $this->formsClient->getForm($credentials, $formId);
        } catch (Throwable) {
            return [];
        }

        return $this->builder->titlesFromQuestions(
            is_array($form['questions'] ?? null) ? $form['questions'] : [],
        );
    }
}
