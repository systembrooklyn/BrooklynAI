<?php

namespace App\Modules\Execution\Application\Strategies;

use App\Modules\Automation\Core\Entities\Workflow;
use App\Modules\Automation\Core\Entities\WorkflowTrigger;
use App\Modules\Automation\Core\Exceptions\WorkflowNotFoundException;
use App\Modules\Automation\Core\Repositories\WorkflowRepository;
use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Connections\Core\Exceptions\ConnectionNotFoundException;
use App\Modules\Connections\Core\Exceptions\GoogleCredentialsUnavailableException;
use App\Modules\Execution\Application\Actions\RunWorkflowAction;
use App\Modules\Execution\Application\Contracts\TriggerStrategy;
use App\Modules\Execution\Application\DTOs\RunWorkflowInput;
use App\Modules\Execution\Application\DTOs\StrategyResult;
use App\Modules\Execution\Application\Services\FormsTriggerPayloadBuilder;
use App\Modules\Execution\Core\Entities\Execution;
use App\Modules\Execution\Core\Exceptions\ExecutionAlreadyRunningException;
use App\Modules\Execution\Core\Exceptions\WorkflowNotExecutableException;
use App\Modules\Execution\Core\Repositories\ExecutionRepository;
use App\Modules\Execution\Core\ValueObjects\ExecutionStatus;
use App\Modules\Integrations\Infrastructure\Google\Forms\GoogleFormsClient;
use DateTimeImmutable;
use Google\Service\Exception as GoogleServiceException;
use Illuminate\Support\Facades\Log;

/**
 * Polling strategy for the google.forms `new_form_response` trigger.
 *
 * Dispatched by PollStrategy. NEVER registered directly in
 * TriggerStrategyRegistry: that registry keys on strategyKey() with
 * last-write-wins, so a second 'poll' entry would overwrite the Drive and
 * Sheets dispatcher.
 *
 * ── TYPE CONTRACT ─────────────────────────────────────────────────────────
 * RunWorkflowResult::$execution is ExecutionData, whose $status is a STRING
 * (ExecutionData::fromEntity passes $execution->status->value).
 * ExecutionRepository::findByIdempotencyKey() returns the Core Execution
 * entity, whose $status is an ExecutionStatus ENUM.
 * The two comparisons below are deliberately different.
 *
 * ── WINDOW + CURSOR ───────────────────────────────────────────────────────
 * runtime_state keys owned by this strategy:
 *   last_seen_submit_time  int    committed cursor (epoch seconds)
 *   page_token             ?string continuation WITHIN the current window
 *   window_start           ?int   lower bound of the in-flight window
 *   window_max_submit_time ?int   max handled timestamp across the window
 *
 * ── TRIGGER PAYLOAD ───────────────────────────────────────────────────────
 * FormsTriggerPayloadBuilder::build() returns BOTH shapes so both
 * template conventions resolve:
 *   flat:     trigger.form_id / trigger.response_id /
 *             trigger.respondent_email / trigger.answers (rich map keyed
 *             by question_id: {question_id, values, file_upload_ids})
 *   output:   trigger.output.email / trigger.output.name /
 *             trigger.output.phone / trigger.output.answers (flat values
 *             keyed by question_id AND by question title)
 * Question titles come from trigger config['question_titles']
 * (question_id => title, stored by the editor when the trigger is
 * configured) or, failing that, a best-effort getForm() call per tick.
 * Title lookup failure never blocks polling: titles are simply unknown
 * for that tick and name/phone fall back to question_id matching.
 *
 * A "window" is one `timestamp >= lower` query, where
 * lower = cursor - OVERLAP_SECONDS. The overlap re-fetches the boundary so
 * responses sharing a timestamp are never skipped. Response IDs are opaque:
 * they are used ONLY as a deterministic sort tiebreaker, never to decide
 * whether a response was already handled. Duplicate suppression is the
 * executions idempotency index plus retry-chain classification.
 *
 * The cursor advances ONLY when the whole window has been consumed and every
 * response in it was HANDLED. It is monotonic: max(cursor, window max).
 *
 * ── NO STARVATION ─────────────────────────────────────────────────────────
 * A per-tick page/execution budget never silently drops the remainder. When
 * the budget is reached with pages left, the strategy persists page_token +
 * window_start + window_max_submit_time and the NEXT tick resumes the SAME
 * window from that token. Backlog therefore drains across ticks regardless
 * of volume. If Google rejects a stale continuation token, the continuation
 * is cleared and the window restarts from the unchanged cursor — safe,
 * because already-handled responses are suppressed by idempotency.
 *
 * ── RETRY CHAIN ───────────────────────────────────────────────────────────
 * RecoverFailedPollExecutionsCommand creates children keyed `<root>#r<n>`
 * and CAS-increments the root's retry_attempts BEFORE dispatching. The root
 * stays "failed" forever. ExecutionRepository exposes no descendant query,
 * so children are resolved through the deterministic keys using the existing
 * findByIdempotencyKey(). A missing child with an exhausted budget means a
 * dispatch failed after the counter increment: the response stays BLOCKED
 * and requires manual investigation. It is never silently skipped.
 */
final class GoogleFormsResponsePollStrategy implements TriggerStrategy
{
    private const STRATEGY_KEY = 'poll';
    private const INTEGRATION_KEY = 'google.forms';
    private const TRIGGER_KEY = 'new_form_response';

    private const STATE_CURSOR = 'last_seen_submit_time';
    private const STATE_PAGE_TOKEN = 'page_token';
    private const STATE_WINDOW_START = 'window_start';
    private const STATE_WINDOW_MAX = 'window_max_submit_time';

    private const OVERLAP_SECONDS = 300;
    private const PAGE_SIZE = 50;
    private const MAX_PAGES_PER_TICK = 4;
    private const MAX_EXECUTIONS_PER_TICK = 50;
    private const DEFAULT_INTERVAL_MINUTES = 5;

    /** Mirrors RecoverFailedPollExecutionsCommand::MAX_RETRIES. */
    private const MAX_RETRIES = 3;

    /** executions.idempotency_key is 191 chars; recovery appends "#r<n>". */
    private const MAX_KEY_LENGTH = 180;

    private const VERDICT_HANDLED = 'handled';
    private const VERDICT_IN_FLIGHT = 'in_flight';
    private const VERDICT_BLOCKED = 'blocked';

    public function __construct(
        private readonly WorkflowRepository $workflows,
        private readonly ExecutionRepository $executions,
        private readonly GoogleCredentialsResolver $credentialsResolver,
        private readonly GoogleFormsClient $formsClient,
        private readonly FormsTriggerPayloadBuilder $payloadBuilder,
        private readonly RunWorkflowAction $runWorkflow,
    ) {}

    public function strategyKey(): string
    {
        return self::STRATEGY_KEY;
    }

    public function process(
        Workflow $workflow,
        WorkflowTrigger $trigger,
        DateTimeImmutable $now,
    ): StrategyResult {
        if ($workflow->id === null) {
            return StrategyResult::skipped('missing_workflow_id');
        }

        if ($trigger->integrationKey !== self::INTEGRATION_KEY) {
            return StrategyResult::skipped('unsupported_integration');
        }

        if ($trigger->triggerKey !== self::TRIGGER_KEY) {
            return StrategyResult::skipped('unsupported_trigger');
        }

        $formId = $trigger->config['form_id'] ?? null;
        if (! is_string($formId) || trim($formId) === '') {
            throw new \RuntimeException('form_id is required for this trigger.');
        }
        $formId = trim($formId);

        $workflowId = (int) $workflow->id;

        // No blanket in-progress short-circuit here: retry-chain
        // classification below must be able to see running roots/children
        // and report them as response_in_flight. RunWorkflowAction still
        // refuses to create a concurrent execution, and that refusal is
        // handled as execution_in_progress in the response loop.

        try {
            $credentials = $this->credentialsResolver->resolve(
                $workflow->userId,
                $trigger->connectionId,
            );
        } catch (ConnectionNotFoundException | GoogleCredentialsUnavailableException) {
            return StrategyResult::skipped('credentials_unavailable');
        }

        $state = $trigger->runtimeState ?? [];
        $cursor = $this->readInt($state, self::STATE_CURSOR);

        // Baseline: matches GmailPollStrategy's cursor initialisation. Fire
        // nothing on the first tick; responses submitted before it are ignored.
        if ($cursor === null) {
            $this->persistState($trigger, $now, [
                self::STATE_CURSOR => $now->getTimestamp(),
                self::STATE_PAGE_TOKEN => null,
                self::STATE_WINDOW_START => null,
                self::STATE_WINDOW_MAX => null,
            ]);

            return StrategyResult::skipped('baseline_initialized');
        }

        // Question titles for payload normalisation (see FormsTriggerPayloadBuilder).
        // Resolved once per tick, after the baseline so the first tick
        // makes no extra API call; a failure here never blocks polling.
        $questionTitles = $this->resolveQuestionTitles($trigger, $credentials, $formId);

        $resumeToken = $this->readString($state, self::STATE_PAGE_TOKEN);
        $resumeStart = $this->readInt($state, self::STATE_WINDOW_START);
        $isContinuation = $resumeToken !== null && $resumeStart !== null;

        $lower = $isContinuation
            ? $resumeStart
            : max(0, $cursor - self::OVERLAP_SECONDS);

        $filter = 'timestamp >= ' . $this->zulu($lower);

        $windowMax = $isContinuation
            ? $this->readInt($state, self::STATE_WINDOW_MAX)
            : null;

        $pageToken = $resumeToken;
        $pages = 0;
        $executed = 0;
        $handledAny = false;
        $blockedReason = null;
        $windowComplete = false;
        $nextToken = null;

        while ($pages < self::MAX_PAGES_PER_TICK) {
            try {
                $page = $this->formsClient->listResponses(
                    $credentials,
                    $formId,
                    $filter,
                    self::PAGE_SIZE,
                    $pageToken,
                );
            } catch (GoogleServiceException $e) {
                $code = (int) $e->getCode();

                // A resumed continuation token can be rejected once the
                // underlying result set moves. Restart the window from the
                // unchanged cursor; idempotency absorbs the re-fetch.
                if ($isContinuation && ($code === 400 || $code === 404)) {
                    Log::warning('Forms poll: continuation token rejected, restarting window', [
                        'workflow_id' => $workflowId,
                        'form_id' => $formId,
                        'code' => $code,
                    ]);

                    $this->persistState($trigger, $now, $this->clearedContinuation());

                    return StrategyResult::skipped('pagination_restarted');
                }

                $this->persistState($trigger, $now, []);

                return $this->fetchFailure($e, $workflowId, $formId);
            } catch (ConnectionNotFoundException | GoogleCredentialsUnavailableException) {
                $this->persistState($trigger, $now, []);

                return StrategyResult::skipped('credentials_unavailable');
            }

            $pages++;

            foreach ($page['responses'] ?? [] as $raw) {
                if (! is_array($raw)) {
                    $blockedReason = 'malformed_response_payload';
                    break;
                }

                $responseId = $raw['response_id'] ?? null;
                $ts = $this->responseTimestamp($raw);

                if (! is_string($responseId) || $responseId === '' || $ts === null) {
                    $blockedReason = 'malformed_response_payload';
                    break;
                }

                $idempotencyKey = $this->idempotencyKey($formId, $responseId);
                $root = $this->executions->findByIdempotencyKey($workflowId, $idempotencyKey);

                if ($root !== null) {
                    $verdict = $this->classifyExecutionChain($root, $workflowId);
                } else {
                    try {
                        $result = $this->runWorkflow->execute(new RunWorkflowInput(
                            userId: $workflow->userId,
                            workflowId: $workflowId,
                            triggerPayload: $this->payloadBuilder->build($formId, $raw, $questionTitles),
                            idempotencyKey: $idempotencyKey,
                            triggerSource: 'poll',
                        ));
                    } catch (ExecutionAlreadyRunningException) {
                        $blockedReason = 'execution_in_progress';
                        break;
                    } catch (WorkflowNotFoundException | WorkflowNotExecutableException $e) {
                        Log::warning('Forms poll: workflow not executable, cursor unchanged', [
                            'workflow_id' => $workflowId,
                            'message' => $e->getMessage(),
                        ]);
                        $blockedReason = 'workflow_not_executable';
                        break;
                    }

                    // ExecutionData::$status is a STRING, not the enum.
                    if ($result->execution->status === ExecutionStatus::Completed->value) {
                        if (! $result->replayed) {
                            $executed++;
                        }

                        $handledAny = true;
                        $windowMax = $windowMax === null ? $ts : max($windowMax, $ts);
                        continue;
                    }

                    // Failed / running / pending: classify from durable state
                    // so the retry chain is taken into account.
                    $root = $this->executions->findByIdempotencyKey($workflowId, $idempotencyKey);
                    $verdict = $root !== null
                        ? $this->classifyExecutionChain($root, $workflowId)
                        : self::VERDICT_IN_FLIGHT;
                }

                if ($verdict === self::VERDICT_HANDLED) {
                    $handledAny = true;
                    $windowMax = $windowMax === null ? $ts : max($windowMax, $ts);
                    continue;
                }

                if ($verdict === self::VERDICT_BLOCKED) {
                    Log::warning('Forms poll: response blocked, manual investigation required', [
                        'workflow_id' => $workflowId,
                        'form_id' => $formId,
                        'response_id' => $responseId,
                        'idempotency_key' => $idempotencyKey,
                    ]);
                    $blockedReason = 'response_blocked';
                    break;
                }

                $blockedReason = 'response_in_flight';
                break;
            }

            if ($blockedReason !== null) {
                break;
            }

            $nextToken = $page['next_page_token'] ?? null;
            $nextToken = is_string($nextToken) && $nextToken !== '' ? $nextToken : null;

            if ($nextToken === null) {
                $windowComplete = true;
                break;
            }

            // Budget is checked at PAGE boundaries only, so a continuation
            // token always points at a page we have not started processing.
            if ($executed >= self::MAX_EXECUTIONS_PER_TICK) {
                break;
            }

            $pageToken = $nextToken;
        }

        // Blocked: never advance, never keep a continuation that could skip
        // the blocked response. The window restarts next tick.
        if ($blockedReason !== null) {
            $this->persistState($trigger, $now, $this->clearedContinuation());

            return $executed > 0
                ? StrategyResult::executed($executed)
                : StrategyResult::skipped($blockedReason);
        }

        // Window fully consumed: commit the cursor monotonically.
        if ($windowComplete) {
            $newCursor = $windowMax === null ? $cursor : max($cursor, $windowMax);

            $this->persistState($trigger, $now, array_merge(
                $this->clearedContinuation(),
                [self::STATE_CURSOR => $newCursor],
            ));

            return $handledAny
                ? StrategyResult::executed($executed)
                : StrategyResult::skipped('no_new_responses');
        }

        // Budget reached with pages remaining: persist the continuation so
        // the next tick resumes the SAME window. Cursor stays put.
        $this->persistState($trigger, $now, [
            self::STATE_PAGE_TOKEN => $nextToken,
            self::STATE_WINDOW_START => $lower,
            self::STATE_WINDOW_MAX => $windowMax,
        ]);

        return StrategyResult::executed($executed);
    }

    /**
     * Classify the root execution plus its direct recovery children.
     *
     * $root is the Core Execution entity, so $root->status is an ENUM.
     * All recovery children are direct children of the root: the command
     * scans roots only (idempotency_key NOT LIKE '%#r%') and always passes
     * the root id as retryOfId. Their keys are deterministic, so the existing
     * findByIdempotencyKey() is sufficient — no repository change needed.
     */
    private function classifyExecutionChain(Execution $root, int $workflowId): string
    {
        if ($root->status === ExecutionStatus::Completed) {
            return self::VERDICT_HANDLED;
        }

        if ($root->status->isInProgress()) {
            return self::VERDICT_IN_FLIGHT;
        }

        $rootKey = $root->idempotencyKey;
        if ($rootKey === null || $rootKey === '') {
            return self::VERDICT_BLOCKED;
        }

        $anyCompleted = false;
        $anyInFlight = false;
        $anyMissing = false;

        for ($attempt = 1; $attempt <= self::MAX_RETRIES; $attempt++) {
            $child = $this->executions->findByIdempotencyKey(
                $workflowId,
                $rootKey . '#r' . $attempt,
            );

            if ($child === null) {
                $anyMissing = true;
                continue;
            }

            if ($child->status === ExecutionStatus::Completed) {
                $anyCompleted = true;
                continue;
            }

            if ($child->status->isInProgress()) {
                $anyInFlight = true;
            }
        }

        // A successful retry wins even if a later sibling is still running.
        if ($anyCompleted) {
            return self::VERDICT_HANDLED;
        }

        if ($anyInFlight) {
            return self::VERDICT_IN_FLIGHT;
        }

        if ($root->retryAttempts < self::MAX_RETRIES) {
            return self::VERDICT_IN_FLIGHT;
        }

        if ($anyMissing) {
            Log::warning('Forms poll: retry budget exhausted with missing retry execution', [
                'workflow_id' => $workflowId,
                'execution_id' => $root->id,
                'retry_attempts' => $root->retryAttempts,
            ]);
        }

        return self::VERDICT_BLOCKED;
    }

    /**
     * @return array<string, mixed>
     */
    private function clearedContinuation(): array
    {
        return [
            self::STATE_PAGE_TOKEN => null,
            self::STATE_WINDOW_START => null,
            self::STATE_WINDOW_MAX => null,
        ];
    }

    /**
     * Resolve question_id => title for this form.
     *
     * Preferred source is trigger config['question_titles'], stored by
     * the editor when the trigger is configured (it already called
     * get_form_details). Otherwise one best-effort getForm() call is
     * made per tick. ANY failure (including a 401/403 under drive.file,
     * or a test double with no getForm) returns [] and is logged at
     * debug level — polling continues with question_id-only output.
     *
     * @return array<string, string>
     */
    private function resolveQuestionTitles(
        WorkflowTrigger $trigger,
        mixed $credentials,
        string $formId,
    ): array {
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
        } catch (\Throwable $e) {
            Log::debug('Forms poll: question titles unavailable, using question ids only', [
                'form_id' => $formId,
                'message' => $e->getMessage(),
            ]);

            return [];
        }

        $titles = [];
        foreach (is_array($form['questions'] ?? null) ? $form['questions'] : [] as $question) {
            if (! is_array($question)) {
                continue;
            }
            $questionId = $question['question_id'] ?? null;
            $title = $question['title'] ?? null;
            if (is_string($questionId) && $questionId !== '' && is_string($title) && trim($title) !== '') {
                $titles[$questionId] = trim($title);
            }
        }

        return $titles;
    }

    private function idempotencyKey(string $formId, string $responseId): string
    {
        $key = 'forms:response:' . $formId . ':' . $responseId;

        if (strlen($key) <= self::MAX_KEY_LENGTH) {
            return $key;
        }

        return 'forms:response:h-' . hash('sha256', $formId . ':' . $responseId);
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function responseTimestamp(array $response): ?int
    {
        foreach (['last_submitted_time', 'create_time'] as $field) {
            $value = $response[$field] ?? null;
            if (! is_string($value) || $value === '') {
                continue;
            }

            try {
                return (new DateTimeImmutable($value))->getTimestamp();
            } catch (\Throwable) {
                continue;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function readInt(array $state, string $key): ?int
    {
        $value = $state[$key] ?? null;

        if (is_int($value)) {
            return $value;
        }

        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function readString(array $state, string $key): ?string
    {
        $value = $state[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * RFC3339 UTC with the Zulu suffix the Forms API filter expects.
     * DateTimeInterface::ATOM would emit "+00:00" instead of "Z".
     */
    private function zulu(int $epochSeconds): string
    {
        return (new DateTimeImmutable('@' . $epochSeconds))->format('Y-m-d\TH:i:s\Z');
    }

    private function fetchFailure(
        GoogleServiceException $e,
        int $workflowId,
        string $formId,
    ): StrategyResult {
        $code = (int) $e->getCode();

        Log::warning('Forms poll: responses list failed', [
            'workflow_id' => $workflowId,
            'form_id' => $formId,
            'code' => $code,
        ]);

        return match (true) {
            $code === 429, $code >= 500 => StrategyResult::skipped('forms_transient_failure'),
            $code === 404 => StrategyResult::skipped('form_not_found'),
            $code === 401, $code === 403 => StrategyResult::skipped('form_not_accessible'),
            default => StrategyResult::skipped('forms_fetch_failed'),
        };
    }

    /**
     * Merge into the existing runtime_state so unrelated keys survive, and
     * preserve poll_cursor which this strategy does not own.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function persistState(
        WorkflowTrigger $trigger,
        DateTimeImmutable $now,
        array $overrides,
    ): void {
        $interval = $trigger->intervalMinutes ?? self::DEFAULT_INTERVAL_MINUTES;
        if ($interval < 1) {
            $interval = self::DEFAULT_INTERVAL_MINUTES;
        }

        $updated = new WorkflowTrigger(
            id: $trigger->id,
            workflowId: $trigger->workflowId,
            integrationKey: $trigger->integrationKey,
            triggerKey: $trigger->triggerKey,
            connectionId: $trigger->connectionId,
            strategy: $trigger->strategy,
            config: $trigger->config,
            intervalMinutes: $trigger->intervalMinutes,
            createdAt: $trigger->createdAt,
            updatedAt: new DateTimeImmutable,
            pollCursor: $trigger->pollCursor,
            nextPollAt: $now->modify('+' . $interval . ' minutes'),
            runtimeState: array_merge($trigger->runtimeState ?? [], $overrides),
        );

        $this->workflows->saveTrigger($updated);
    }
}
