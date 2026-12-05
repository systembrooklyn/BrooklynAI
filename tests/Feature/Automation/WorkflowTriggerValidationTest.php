<?php

namespace Tests\Feature\Automation;

use App\Models\User;
use App\Modules\Automation\Infrastructure\Eloquent\WorkflowModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class WorkflowTriggerValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_or_updated_file_in_folder_requires_folder_id(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $workflow = WorkflowModel::create([
            'user_id' => $user->id,
            'name' => 'Test Workflow',
            'status' => 'draft',
        ]);

        // 1. Missing config entirely
        $response = $this->putJson("/api/workflows/{$workflow->id}/trigger", [
            'integration_key' => 'google.drive',
            'trigger_key' => 'new_or_updated_file_in_folder',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['config.folder_id']);

        // 2. Config present but missing folder_id
        $response = $this->putJson("/api/workflows/{$workflow->id}/trigger", [
            'integration_key' => 'google.drive',
            'trigger_key' => 'new_or_updated_file_in_folder',
            'config' => [],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['config.folder_id']);

        // 3. Config present with empty string folder_id
        $response = $this->putJson("/api/workflows/{$workflow->id}/trigger", [
            'integration_key' => 'google.drive',
            'trigger_key' => 'new_or_updated_file_in_folder',
            'config' => ['folder_id' => '   '],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['config.folder_id']);
    }

    public function test_other_triggers_do_not_require_folder_id(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $workflow = WorkflowModel::create([
            'user_id' => $user->id,
            'name' => 'Test Workflow',
            'status' => 'draft',
        ]);

        // We use a fake/legacy trigger here just to prove it doesn't throw a 422 for missing folder_id.
        // It might fail later due to "Unknown trigger", but it should pass folder_id validation.
        $response = $this->putJson("/api/workflows/{$workflow->id}/trigger", [
            'integration_key' => 'google.gmail',
            'trigger_key' => 'new_email_received',
            'config' => [], // No folder_id
        ]);

        // It should fail because the trigger is commented out in the catalog, NOT because of folder_id
        $response->assertStatus(422);
        $response->assertJsonMissingValidationErrors(['config.folder_id']);
    }
}
