<?php

namespace Tests\Feature\Automation;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WorkflowVariablesHttpTest extends TestCase
{
    use RefreshDatabase;

    private function createWorkflow(User $user): int
    {
        Sanctum::actingAs($user);

        return (int) $this->postJson('/api/workflows', ['name' => 'F'])->json('data.id');
    }

    private function addFormsTrigger(int $id): void
    {
        $this->putJson('/api/workflows/' . $id . '/trigger', [
            'integration_key' => 'google.forms',
            'trigger_key' => 'new_form_response',
            'config' => ['form_id' => 'form-1'],
        ])->assertStatus(200);
    }

    private function addGmailStep(int $id): void
    {
        $this->postJson('/api/workflows/' . $id . '/steps', [
            'integration_key' => 'google.gmail',
            'action_key' => 'send_email',
            'config' => [
                'to' => '{{ trigger.output.email }}',
                'subject' => 'New response',
                'body' => 'Hi {{ trigger.output.name }}',
            ],
        ])->assertStatus(201);
    }

    public function test_variables_requires_authentication(): void
    {
        $this->getJson('/api/workflows/1/variables')->assertStatus(401);
    }

    public function test_variables_returns_404_for_missing_workflow(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/workflows/999/variables')->assertStatus(404);
    }

    public function test_variables_lists_trigger_and_step_paths(): void
    {
        $user = User::factory()->create();
        $id = $this->createWorkflow($user);
        $this->addFormsTrigger($id);
        $this->addGmailStep($id);

        $response = $this->getJson('/api/workflows/' . $id . '/variables');

        $response->assertStatus(200);
        $paths = collect($response->json('data.variables'))->pluck('path')->all();

        $this->assertContains('trigger.output.email', $paths);
        $this->assertContains('trigger.output.answers', $paths);
        $this->assertContains('trigger.respondent_email', $paths);
        $this->assertContains('trigger.response_id', $paths);
        $this->assertContains('trigger.form_id', $paths);
        $this->assertContains('trigger.output.response_id', $paths);

        $responseId = collect($response->json('data.variables'))
            ->firstWhere('path', 'trigger.response_id');
        $this->assertSame('string', $responseId['type']);
        $this->assertSame('guaranteed', $responseId['availability']);
        $this->assertContains('steps.1.output', $paths);
        $this->assertContains('steps.1.output.sent', $paths);
        $this->assertContains('steps.1.output.message_id', $paths);

        $email = collect($response->json('data.variables'))
            ->firstWhere('path', 'trigger.output.email');
        $this->assertSame('string', $email['type']);
        $this->assertSame('trigger', $email['source']['type']);
        $this->assertSame('new_form_response', $email['source']['trigger_key']);
    }

    public function test_variables_for_step_limits_to_earlier_nodes(): void
    {
        $user = User::factory()->create();
        $id = $this->createWorkflow($user);
        $this->addFormsTrigger($id);
        $this->addGmailStep($id);

        $response = $this->getJson('/api/workflows/' . $id . '/variables?for_step=1');

        $response->assertStatus(200);
        $paths = collect($response->json('data.variables'))->pluck('path')->all();

        $this->assertContains('trigger.output.email', $paths);
        $this->assertNotContains('steps.1.output.sent', $paths);
    }

    public function test_variables_rejects_invalid_for_step(): void
    {
        $user = User::factory()->create();
        $id = $this->createWorkflow($user);

        $this->getJson('/api/workflows/' . $id . '/variables?for_step=0')->assertStatus(422);
    }

    public function test_variables_for_undeclared_action_lists_only_the_object_root(): void
    {
        $user = User::factory()->create();
        $id = $this->createWorkflow($user);
        $this->addFormsTrigger($id);

        // get_form_details has no verified output shape, so only the
        // steps.N.output object itself may be listed.
        $this->postJson('/api/workflows/' . $id . '/steps', [
            'integration_key' => 'google.forms',
            'action_key' => 'get_form_details',
            'config' => ['form_id' => 'form-1'],
        ])->assertStatus(201);

        $paths = collect($this->getJson('/api/workflows/' . $id . '/variables')->json('data.variables'))
            ->pluck('path')->all();

        $this->assertContains('steps.1.output', $paths);
        $this->assertNotContains('steps.1.output.id', $paths);
    }
}
