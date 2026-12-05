<?php

namespace Tests\Feature;

use Tests\TestCase;

class SpaBasicAuthTest extends TestCase
{
    public function test_app_shell_is_open_when_gate_is_not_configured(): void
    {
        config(['app.spa_basic_auth_user' => null]);
        config(['app.spa_basic_auth_password' => null]);

        $this->get('/app')->assertOk();
    }

    public function test_app_shell_requires_credentials_when_gate_is_configured(): void
    {
        config(['app.spa_basic_auth_user' => 'team']);
        config(['app.spa_basic_auth_password' => 'secret-pass']);

        $response = $this->get('/app');

        $response->assertStatus(401);
        $response->assertHeader('WWW-Authenticate', 'Basic realm="BrooklynAI test console"');
    }

    public function test_app_shell_rejects_wrong_credentials(): void
    {
        config(['app.spa_basic_auth_user' => 'team']);
        config(['app.spa_basic_auth_password' => 'secret-pass']);

        $this->withBasicAuth('team', 'wrong-pass')
            ->get('/app')
            ->assertStatus(401);
    }

    public function test_app_shell_accepts_correct_credentials(): void
    {
        config(['app.spa_basic_auth_user' => 'team']);
        config(['app.spa_basic_auth_password' => 'secret-pass']);

        $this->withBasicAuth('team', 'secret-pass')
            ->get('/app')
            ->assertOk();
    }

    public function test_gate_does_not_protect_api_routes(): void
    {
        config(['app.spa_basic_auth_user' => 'team']);
        config(['app.spa_basic_auth_password' => 'secret-pass']);

        // API auth is unchanged: unauthenticated API calls still get
        // the API's own 401 JSON, never the Basic Auth challenge.
        $response = $this->getJson('/api/user');

        $response->assertStatus(401);
        $this->assertNull($response->headers->get('WWW-Authenticate'));
    }
}
