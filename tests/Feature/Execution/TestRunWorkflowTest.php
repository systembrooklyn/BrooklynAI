<?php

namespace Tests\Feature\Execution;

use App\Models\User;
use App\Modules\Automation\Infrastructure\Eloquent\WorkflowModel;
use App\Modules\Automation\Infrastructure\Eloquent\WorkflowTriggerModel;
use App\Modules\Connections\Core\Contracts\GoogleCredentialsResolver;
use App\Modules\Execution\Core\Contracts\ActionInvoker;
use App\Modules\Integrations\Infrastructure\Google\Forms\GoogleFormsClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\Fakes\FakeActionInvoker;
use Tests\Support\Fakes\FakeGoogleCredentialsResolver;
use Tests\Support\Fakes\FakeGoogleFormsClient;
use Tests\TestCase;

class TestRunWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private FakeActionInvoker $invoker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->invoker = new FakeActionInvoker;
        $this->invoker->onInvoke = fn () => ['sent' => true, 'message_id' => 'test-msg'];
        $this->app->instance(ActionInvoker::class, $this->invoker);
        $this->app->instance(GoogleCredentialsResolver::class, new FakeGoogleCredentialsResolver);
    }

    private function formsWorkflowWithGmailStep(User $user): int
    {
        Sanctum::actingAs($user);

        $id = (int) $this->postJson('/api/workflows', ['name' => 'Test flow'])->json('data.id');

        $this->putJson('/api/workflows/'.$id.'/trigger', [
            'integration_key' => 'google.forms',
            'trigger_key' => 'new_form_response',
            'config' => ['form_id' => 'form-1'],
        ])->assertStatus(200);

        $this->postJson('/api/workflows/'.$id.'/steps', [
            'integration_key' => 'google.gmail',
            'action_key' => 'send_email',
            'config' => [
                'to' => '{{ trigger.output.email }}',
                'subject' => 'Thanks',
                'body' => 'Hi {{ trigger.output.name }}, phone {{ trigger.output.phone }}',
                'is_html' => false,
            ],
        ])->assertStatus(201);

        return $id;
    }

    public function test_preview_custom_mode_resolves_step_inputs_without_invoking(): void
    {
        $user = User::factory()->create();
        $id = $this->formsWorkflowWithGmailStep($user);

        $response = $this->postJson('/api/workflows/'.$id.'/test-run/preview', [
            'mode' => 'custom',
            'payload' => ['output' => ['email' => 'person@example.com', 'name' => 'Person', 'phone' => null]],
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.mode', 'custom');
        $response->assertJsonPath('data.steps.0.resolved_config.to', 'person@example.com');
        $response->assertJsonPath('data.steps.0.resolved_config.body', 'Hi Person, phone ');
        $response->assertJsonPath('data.warnings.0.code', 'empty_value');
        $this->assertCount(0, $this->invoker->invocations);
        $this->assertDatabaseCount('executions', 0);
    }

    public function test_run_custom_mode_executes_as_test_and_resolves_templates(): void
    {
        $user = User::factory()->create();
        $id = $this->formsWorkflowWithGmailStep($user);

        $response = $this->postJson('/api/workflows/'.$id.'/test-run', [
            'mode' => 'custom',
            'payload' => ['output' => ['email' => 'person@example.com', 'name' => 'Person', 'phone' => '0100']],
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.execution.status', 'completed');
        $response->assertJsonPath('data.execution.trigger_source', 'test');
        $response->assertJsonPath('data.test.mode', 'custom');

        $this->assertCount(1, $this->invoker->invocations);
        $this->assertSame('person@example.com', $this->invoker->invocations[0]['config']['to']);

        $this->assertDatabaseHas('executions', [
            'workflow_id' => $id,
            'trigger_source' => 'test',
            'status' => 'completed',
        ]);

        $execution = $response->json('data.execution');
        $this->assertStringStartsWith('test:', (string) ($execution['idempotency_key'] ?? ''));
    }

    public function test_run_sample_mode_generates_payload_from_trigger_shape(): void
    {
        $user = User::factory()->create();
        $id = $this->formsWorkflowWithGmailStep($user);

        $response = $this->postJson('/api/workflows/'.$id.'/test-run', ['mode' => 'sample']);

        $response->assertStatus(201);
        $response->assertJsonPath('data.test.mode', 'sample');
        $response->assertJsonPath('data.test.payload.output.email', 'test@example.com');
        $response->assertJsonPath('data.test.payload.output.name', 'Test User');
        $response->assertJsonPath('data.execution.status', 'completed');
    }

    public function test_run_latest_mode_uses_newest_form_response_without_touching_poll_state(): void
    {
        $user = User::factory()->create();
        $id = $this->formsWorkflowWithGmailStep($user);

        $client = new FakeGoogleFormsClient;
        $client->nextGetFormReturn = [
            'form_id' => 'form-1',
            'title' => 'Sign up',
            'description' => null,
            'questions' => [
                ['question_id' => 'q-email', 'item_id' => 'i1', 'title' => 'email', 'type' => 'short', 'required' => true],
                ['question_id' => 'q-name', 'item_id' => 'i2', 'title' => 'name', 'type' => 'short', 'required' => false],
            ],
        ];
        $client->nextListResponsesReturn = [
            'responses' => [
                [
                    'response_id' => 'old',
                    'create_time' => '2026-12-01T10:00:00Z',
                    'last_submitted_time' => '2026-12-01T10:00:00Z',
                    'respondent_email' => 'old@example.com',
                    'answers' => ['q-email' => ['values' => ['old@example.com']]],
                ],
                [
                    'response_id' => 'new',
                    'create_time' => '2026-12-01T12:00:00Z',
                    'last_submitted_time' => '2026-12-01T12:00:00Z',
                    'respondent_email' => 'new@example.com',
                    'answers' => [
                        'q-email' => ['values' => ['new@example.com']],
                        'q-name' => ['values' => ['New Person']],
                    ],
                ],
            ],
            'next_page_token' => null,
        ];
        $this->app->instance(GoogleFormsClient::class, $client);

        $triggerBefore = WorkflowTriggerModel::where('workflow_id', $id)->first();

        $response = $this->postJson('/api/workflows/'.$id.'/test-run', ['mode' => 'latest']);

        $response->assertStatus(201);
        $response->assertJsonPath('data.test.mode', 'latest');
        $response->assertJsonPath('data.test.payload.response_id', 'new');
        $response->assertJsonPath('data.test.payload.output.email', 'new@example.com');
        $response->assertJsonPath('data.test.payload.output.name', 'New Person');
        $this->assertSame('new@example.com', $this->invoker->invocations[0]['config']['to']);

        $triggerAfter = WorkflowTriggerModel::where('workflow_id', $id)->first();
        $this->assertSame($triggerBefore->runtime_state, $triggerAfter->runtime_state);
        $this->assertSame(
            $triggerBefore->next_poll_at?->toIso8601String(),
            $triggerAfter->next_poll_at?->toIso8601String(),
        );
    }

    public function test_latest_mode_without_responses_suggests_sample(): void
    {
        $user = User::factory()->create();
        $id = $this->formsWorkflowWithGmailStep($user);

        $this->app->instance(GoogleFormsClient::class, new FakeGoogleFormsClient);

        $response = $this->postJson('/api/workflows/'.$id.'/test-run', ['mode' => 'latest']);

        $response->assertStatus(422);
        $response->assertJsonPath('error', 'test_data_unavailable');
        $response->assertJsonPath('context.suggested_mode', 'sample');
    }

    public function test_paused_workflow_can_be_test_run(): void
    {
        $user = User::factory()->create();
        $id = $this->formsWorkflowWithGmailStep($user);

        WorkflowModel::where('id', $id)->update(['status' => 'paused']);

        $response = $this->postJson('/api/workflows/'.$id.'/test-run', ['mode' => 'sample']);

        $response->assertStatus(201);
        $response->assertJsonPath('data.execution.status', 'completed');
    }

    public function test_test_run_requires_trigger_and_steps(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $id = (int) $this->postJson('/api/workflows', ['name' => 'Empty'])->json('data.id');

        $this->postJson('/api/workflows/'.$id.'/test-run', ['mode' => 'sample'])
            ->assertStatus(422)
            ->assertJsonPath('error', 'test_requires_trigger');

        $this->putJson('/api/workflows/'.$id.'/trigger', [
            'integration_key' => 'google.forms',
            'trigger_key' => 'new_form_response',
            'config' => ['form_id' => 'form-1'],
        ])->assertStatus(200);

        $this->postJson('/api/workflows/'.$id.'/test-run', ['mode' => 'sample'])
            ->assertStatus(422)
            ->assertJsonPath('error', 'test_requires_steps');
    }

    public function test_custom_mode_requires_payload(): void
    {
        $user = User::factory()->create();
        $id = $this->formsWorkflowWithGmailStep($user);

        $this->postJson('/api/workflows/'.$id.'/test-run', ['mode' => 'custom'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['payload']);
    }
}
