<?php

namespace Tests\Feature\Execution;

use App\Models\User;
use App\Modules\Execution\Application\Services\FormsTriggerPayloadBuilder;
use App\Modules\Automation\Core\Entities\Workflow;
use App\Modules\Automation\Core\Entities\WorkflowTrigger;
use App\Modules\Automation\Core\ValueObjects\ExecutionContext;
use App\Modules\Automation\Infrastructure\Eloquent\WorkflowModel;
use App\Modules\Automation\Infrastructure\Eloquent\WorkflowTriggerModel;
use App\Modules\Automation\Infrastructure\Repositories\EloquentWorkflowRepository;
use App\Modules\Automation\Infrastructure\Template\RegexTemplateResolver;
use App\Modules\Execution\Application\Actions\RunWorkflowAction;
use App\Modules\Execution\Application\Strategies\GoogleFormsResponsePollStrategy;
use App\Modules\Execution\Core\Exceptions\ActionInvocationFailed;
use App\Modules\Execution\Infrastructure\Eloquent\ExecutionModel;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Forms\AddQuestionsHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Forms\GetFormDetailsHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Forms\GetResponseDetailsHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Forms\ReadFormResponsesHandler;
use App\Modules\Execution\Infrastructure\Invokers\Handlers\Forms\UpdateFormHandler;
use App\Modules\Execution\Infrastructure\Repositories\EloquentExecutionRepository;
use App\Modules\Integrations\Application\Services\IntegrationCatalog;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Fakes\FakeGoogleCredentialsResolver;
use Tests\Support\Fakes\FakeGoogleFormsClient;
use Tests\TestCase;

final class GoogleFormsIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const NOW = '2026-11-28T12:00:00Z';

    // ------------------------------------------------------------------
    // Catalog
    // ------------------------------------------------------------------

    public function test_catalog_registers_forms_with_five_actions_and_trigger_on_drive_file_only(): void
    {
        $definition = $this->app->make(IntegrationCatalog::class)->require('google.forms');

        $actionKeys = array_map(fn ($a) => $a->key, $definition->actions);
        $this->assertSame(
            ['get_form_details', 'add_questions', 'update_form', 'read_form_responses', 'get_response_details'],
            $actionKeys,
        );

        $triggerKeys = array_map(fn ($t) => $t->key, $definition->triggers);
        $this->assertSame(['new_form_response'], $triggerKeys);

        foreach ([...$definition->actions, ...$definition->triggers] as $entry) {
            $this->assertSame('forms', $entry->capability);
            $scopes = array_map(fn ($s) => (string) $s->value, $entry->requiredScopes);
            $this->assertSame(['https://www.googleapis.com/auth/drive.file'], $scopes);
        }

        $this->assertSame('poll', $definition->triggers[0]->strategy->value);
    }

    // ------------------------------------------------------------------
    // Handlers
    // ------------------------------------------------------------------

    public function test_each_handler_rejects_missing_form_id(): void
    {
        $resolver = new FakeGoogleCredentialsResolver;
        $client = new FakeGoogleFormsClient;

        $handlers = [
            new GetFormDetailsHandler($resolver, $client),
            new AddQuestionsHandler($resolver, $client),
            new UpdateFormHandler($resolver, $client),
            new ReadFormResponsesHandler($resolver, $client),
            new GetResponseDetailsHandler($resolver, $client),
        ];

        foreach ($handlers as $handler) {
            try {
                $handler->handle(1, null, []);
                $this->fail(get_class($handler) . ' accepted a missing form_id.');
            } catch (ActionInvocationFailed) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_add_questions_handler_builds_create_item_requests(): void
    {
        $client = new FakeGoogleFormsClient;

        $result = (new AddQuestionsHandler(new FakeGoogleCredentialsResolver, $client))->handle(1, null, [
            'form_id' => 'form-1',
            'questions' => json_encode([
                ['title' => 'What is your name?', 'type' => 'text', 'required' => true],
                ['title' => 'Pick a colour', 'type' => 'choice', 'options' => ['Red', 'Blue']],
            ]),
        ]);

        $this->assertSame('form-1', $result['form_id']);
        $this->assertCount(1, $client->batchUpdateCalls);
        $requests = $client->batchUpdateCalls[0]['requests'];
        $this->assertCount(2, $requests);
        $this->assertSame('What is your name?', $requests[0]['createItem']['item']['title']);
        $this->assertSame('text', $requests[0]['createItem']['item']['question']['type']);
        $this->assertSame('choice', $requests[1]['createItem']['item']['question']['type']);
        $this->assertSame(['Red', 'Blue'], $requests[1]['createItem']['item']['question']['options']);
    }

    // ------------------------------------------------------------------
    // Poll: dedup + normalisation + template resolution
    // ------------------------------------------------------------------

    public function test_poll_dedups_repeated_response_and_normalizes_both_payload_shapes(): void
    {
        $now = new DateTimeImmutable(self::NOW);
        $submitted = $now->getTimestamp() - 60;

        $client = new FakeGoogleFormsClient;
        $client->nextGetFormReturn = [
            'form_id' => 'form-1',
            'title' => 'Contact Form',
            'description' => null,
            'questions' => [
                ['question_id' => 'q1', 'title' => 'Full Name', 'type' => 'text', 'required' => true],
                ['question_id' => 'q2', 'title' => 'Phone Number', 'type' => 'text', 'required' => false],
            ],
        ];
        $client->nextListResponsesReturn = $this->page([
            $this->response('r1', $submitted, [
                'q1' => ['question_id' => 'q1', 'values' => ['Amr Hassan'], 'file_upload_ids' => []],
                'q2' => ['question_id' => 'q2', 'values' => ['+201234567890'], 'file_upload_ids' => []],
            ]),
        ]);

        $trigger = $this->seedTrigger(['last_seen_submit_time' => $now->getTimestamp() - 600]);
        $strategy = $this->strategy($client);

        $first = $strategy->process($this->loadWorkflow($trigger), $this->loadTrigger($trigger), $now);
        $this->assertSame(1, $first->executionCount);

        // Same response on the next tick must not execute again.
        $second = $strategy->process($this->loadWorkflow($trigger), $this->loadTrigger($trigger), $now);
        $this->assertSame(0, $second->executionCount);
        $this->assertDatabaseCount('executions', 1);

        $execution = ExecutionModel::query()->firstOrFail();
        $payload = $execution->trigger_payload;

        // Flat shape (unchanged Stage 1 contract).
        $this->assertSame('amr@example.com', $payload['respondent_email']);
        $this->assertSame(['Amr Hassan'], $payload['answers']['q1']['values']);

        // Normalised output shape.
        $this->assertSame('amr@example.com', $payload['output']['email']);
        $this->assertSame('Amr Hassan', $payload['output']['name']);
        $this->assertSame('+201234567890', $payload['output']['phone']);
        $this->assertSame('Amr Hassan', $payload['output']['answers']['q1']);
        $this->assertSame('+201234567890', $payload['output']['answers']['q2']);
        $this->assertSame('Amr Hassan', $payload['output']['answers']['Full Name']);
        $this->assertSame('+201234567890', $payload['output']['answers']['Phone Number']);

        // Both template conventions resolve through the real resolver.
        $resolver = new RegexTemplateResolver;
        $context = new ExecutionContext(triggerPayload: $payload);
        $this->assertSame('amr@example.com', $resolver->resolve('{{ trigger.output.email }}', $context));
        $this->assertSame('Amr Hassan', $resolver->resolve('{{ trigger.output.name }}', $context));
        $this->assertSame('+201234567890', $resolver->resolve('{{ trigger.output.phone }}', $context));
        $this->assertSame('Amr Hassan', $resolver->resolve('{{ trigger.output.answers.q1 }}', $context));
        $this->assertSame('amr@example.com', $resolver->resolve('{{ trigger.respondent_email }}', $context));
        $this->assertSame('Hello Amr Hassan', $resolver->resolve('Hello {{ trigger.output.name }}', $context));
    }

    public function test_poll_without_titles_still_exposes_question_id_answers(): void
    {
        $now = new DateTimeImmutable(self::NOW);
        $submitted = $now->getTimestamp() - 60;

        $client = new FakeGoogleFormsClient;
        $client->nextGetFormReturn['questions'] = [];
        $client->nextListResponsesReturn = $this->page([
            $this->response('r1', $submitted, [
                'q9' => ['question_id' => 'q9', 'values' => ['Answer nine'], 'file_upload_ids' => []],
            ]),
        ]);

        $trigger = $this->seedTrigger(['last_seen_submit_time' => $now->getTimestamp() - 600]);

        $result = $this->strategy($client)->process(
            $this->loadWorkflow($trigger),
            $this->loadTrigger($trigger),
            $now,
        );

        $this->assertSame(1, $result->executionCount);

        $payload = ExecutionModel::query()->firstOrFail()->trigger_payload;
        $this->assertNull($payload['output']['name']);
        $this->assertSame('Answer nine', $payload['output']['answers']['q9']);

        $resolver = new RegexTemplateResolver;
        $context = new ExecutionContext(triggerPayload: $payload);
        $this->assertSame('Answer nine', $resolver->resolve('{{ trigger.output.answers.q9 }}', $context));
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function strategy(FakeGoogleFormsClient $client): GoogleFormsResponsePollStrategy
    {
        return new GoogleFormsResponsePollStrategy(
            new EloquentWorkflowRepository,
            new EloquentExecutionRepository,
            new FakeGoogleCredentialsResolver,
            $client,
            new FormsTriggerPayloadBuilder,
            $this->app->make(RunWorkflowAction::class),
        );
    }

    /**
     * @param  array<string, mixed>|null  $runtimeState
     */
    private function seedTrigger(?array $runtimeState): WorkflowTriggerModel
    {
        $user = User::factory()->create();

        $workflow = WorkflowModel::create([
            'user_id' => $user->id,
            'name' => 'forms-int-' . uniqid(),
            'status' => 'active',
        ]);

        return WorkflowTriggerModel::create([
            'workflow_id' => $workflow->id,
            'integration_key' => 'google.forms',
            'trigger_key' => 'new_form_response',
            'connection_id' => null,
            'strategy' => 'poll',
            'config' => ['form_id' => 'form-1'],
            'interval_minutes' => 5,
            'runtime_state' => $runtimeState,
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $responses
     * @return array<string, mixed>
     */
    private function page(array $responses, ?string $nextPageToken = null): array
    {
        return ['responses' => $responses, 'next_page_token' => $nextPageToken];
    }

    /**
     * @param  array<string, mixed>  $answers
     * @return array<string, mixed>
     */
    private function response(string $id, int $epoch, array $answers = []): array
    {
        $iso = gmdate('Y-m-d\\TH:i:s\\Z', $epoch);

        return [
            'response_id' => $id,
            'create_time' => $iso,
            'last_submitted_time' => $iso,
            'respondent_email' => 'amr@example.com',
            'answers' => $answers,
        ];
    }

    private function loadWorkflow(WorkflowTriggerModel $trigger): Workflow
    {
        $model = WorkflowModel::query()->findOrFail($trigger->workflow_id);
        $entity = (new EloquentWorkflowRepository)->findForUser((int) $model->user_id, (int) $model->id);
        $this->assertNotNull($entity);

        return $entity;
    }

    private function loadTrigger(WorkflowTriggerModel $trigger): WorkflowTrigger
    {
        $entity = (new EloquentWorkflowRepository)->findTriggerForWorkflow((int) $trigger->workflow_id);
        $this->assertNotNull($entity);

        return $entity;
    }
}
