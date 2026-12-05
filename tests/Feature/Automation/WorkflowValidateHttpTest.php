<?php

namespace Tests\Feature\Automation;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WorkflowValidateHttpTest extends TestCase
{
    use RefreshDatabase;

    private function createWorkflow(User $user): int
    {
        Sanctum::actingAs($user);

        return (int) $this->postJson('/api/workflows', ['name' => 'F'])->json('data.id');
    }

    public function test_validate_requires_authentication(): void
    {
        $this->postJson('/api/workflows/1/validate')->assertStatus(401);
    }

    public function test_validate_returns_404_for_missing_workflow(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/workflows/999/validate')->assertStatus(404);
    }

    public function test_validate_flags_missing_trigger(): void
    {
        $user = User::factory()->create();
        $id = $this->createWorkflow($user);

        $response = $this->postJson('/api/workflows/'.$id.'/validate');

        $response->assertStatus(200);
        $response->assertJsonPath('data.valid', false);
        $codes = collect($response->json('data.errors'))->pluck('code')->all();
        $this->assertContains('missing_trigger', $codes);
    }

    public function test_validate_flags_missing_required_fields_and_connection(): void
    {
        $user = User::factory()->create();
        $id = $this->createWorkflow($user);

        $this->putJson('/api/workflows/'.$id.'/trigger', [
            'integration_key' => 'google.forms',
            'trigger_key' => 'new_form_response',
            'config' => ['form_id' => 'form-1'],
        ])->assertStatus(200);

        // Gmail step with no config: `to`, `subject` and `body` are all
        // required, and no connection is attached.
        $this->postJson('/api/workflows/'.$id.'/steps', [
            'integration_key' => 'google.gmail',
            'action_key' => 'send_email',
            'config' => [],
        ])->assertStatus(201);

        $response = $this->postJson('/api/workflows/'.$id.'/validate');

        $response->assertStatus(200);
        $response->assertJsonPath('data.valid', false);

        $errors = collect($response->json('data.errors'));
        $this->assertContains('missing_required_field', $errors->pluck('code')->all());
        $this->assertContains('missing_connection', $errors->pluck('code')->all());
        $this->assertSame('step:1', $errors->firstWhere('code', 'missing_required_field')['location']);
    }

    public function test_validate_flags_invalid_template_syntax(): void
    {
        $user = User::factory()->create();
        $id = $this->createWorkflow($user);

        $this->putJson('/api/workflows/'.$id.'/trigger', [
            'integration_key' => 'google.forms',
            'trigger_key' => 'new_form_response',
            'config' => ['form_id' => 'form-1'],
        ])->assertStatus(200);

        // '{{ trigger. }}' is invalid syntax; the step upsert rejects
        // it, so save the bad config directly to exercise validate.
        \App\Modules\Automation\Infrastructure\Eloquent\WorkflowStepModel::create([
            'workflow_id' => $id,
            'position' => 1,
            'integration_key' => 'google.gmail',
            'action_key' => 'send_email',
            'connection_id' => null,
            'config' => ['to' => '{{ trigger. }}', 'subject' => 'x', 'body' => 'y'],
        ]);

        $response = $this->postJson('/api/workflows/'.$id.'/validate');

        $response->assertStatus(200);
        $response->assertJsonPath('data.valid', false);
        $codes = collect($response->json('data.errors'))->pluck('code')->all();
        $this->assertContains('invalid_template', $codes);
    }
}
