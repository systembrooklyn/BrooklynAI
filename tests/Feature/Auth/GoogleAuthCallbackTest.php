<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Support\Fakes\MocksSocialiteGoogleUser;
use Tests\TestCase;

class GoogleAuthCallbackTest extends TestCase
{
    use MocksSocialiteGoogleUser;
    use RefreshDatabase;

    public function test_callback_redirects_trashed_user_to_account_deleted_page(): void
    {
        $user = User::factory()->create([
            'email' => 'trashed@example.com',
            'has_bot_access' => true,
            'access_expiry' => now()->addMonth(),
        ]);
        $user->delete();

        $this->mockSocialiteGoogleUser(['email' => 'trashed@example.com']);

        $response = $this->get('/api/auth/google/callback?code=fake-code');

        $response->assertStatus(302);
        $location = $response->headers->get('Location');
        $this->assertNotNull($location);
        $this->assertStringEndsWith('/account-deleted.html', $location);
    }

    public function test_callback_redirects_user_without_bot_access_to_null_token(): void
    {
        User::factory()->create([
            'email' => 'nobot@example.com',
            'has_bot_access' => false,
            'access_expiry' => now()->subMonth(),
        ]);

        $this->mockSocialiteGoogleUser(['email' => 'nobot@example.com']);

        $response = $this->get('/api/auth/google/callback?code=fake-code');

        // Production behaviour is the default and unchanged: the real
        // website receives token=null The SPA landing applies only
        // on the callback-spa address.
        $response->assertRedirect('https://www.aibrooklyn.net?token=null');
    }

    public function test_callback_redirects_nonexistent_user_to_null_token(): void
    {
        $this->mockSocialiteGoogleUser(['email' => 'nobody@example.com']);

        $response = $this->get('/api/auth/google/callback?code=fake-code');

        $response->assertRedirect('https://www.aibrooklyn.net?token=null');
    }

    public function test_callback_updates_existing_user_and_redirects_with_token(): void
    {
        $user = User::factory()->create([
            'email' => 'authorized@example.com',
            'has_bot_access' => true,
            'access_expiry' => now()->addMonth(),
            'google_access_token' => null,
            'google_refresh_token' => null,
            'google_token_expires_at' => null,
        ]);

        $this->mockSocialiteGoogleUser([
            'email' => 'authorized@example.com',
            'id' => 'google-id-999',
            'avatar' => 'https://example.com/new-avatar.png',
            'token' => 'new-access-token',
            'refreshToken' => 'new-refresh-token',
        ]);

        $response = $this->get('/api/auth/google/callback?code=fake-code');

        $response->assertStatus(302);
        $location = $response->headers->get('Location');
        $this->assertNotNull($location);
        $this->assertStringStartsWith('https://www.aibrooklyn.net?token=', $location);
        $this->assertNotSame('https://www.aibrooklyn.net?token=null', $location);

        $user->refresh();
        $this->assertSame('new-access-token', $user->google_access_token);
        $this->assertSame('new-refresh-token', $user->google_refresh_token);
        $this->assertSame('google-id-999', $user->google_id);
    }

    public function test_callback_returns_500_on_socialite_exception(): void
    {
        $this->mockSocialiteGoogleUserException(new RuntimeException('Simulated OAuth failure'));

        $response = $this->get('/api/auth/google/callback?code=fake-code');

        $response->assertStatus(500);
        $response->assertJson([
            'error' => 'Login failed',
        ]);
    }

    public function test_callback_landing_uses_google_login_url_when_configured(): void
    {
        config(['app.google_login_url' => 'https://frontend.example.test']);

        User::factory()->create([
            'email' => 'authorized@example.com',
            'has_bot_access' => true,
            'access_expiry' => now()->addMonth(),
        ]);

        $this->mockSocialiteGoogleUser(['email' => 'authorized@example.com']);

        $response = $this->get('/api/auth/google/callback?code=fake-code');

        $response->assertStatus(302);
        $location = $response->headers->get('Location');
        $this->assertNotNull($location);
        $this->assertStringStartsWith('https://frontend.example.test?token=', $location);
    }

    public function test_callback_spa_lands_on_test_console_with_token(): void
    {
        config(['services.google.redirect_spa' => 'http://localhost:8000/api/auth/google/callback-spa']);

        User::factory()->create([
            'email' => 'authorized@example.com',
            'has_bot_access' => true,
            'access_expiry' => now()->addMonth(),
        ]);

        $this->mockSocialiteGoogleUser(['email' => 'authorized@example.com']);

        $response = $this->get('/api/auth/google/callback-spa?code=fake-code');

        // SPA track: the test console login page reads the token,
        // fetches GET /api/user, and strips the query from the URL.
        $response->assertStatus(302);
        [$path, $query, $fragment] = $this->landingParts($response->headers->get('Location'));
        $this->assertSame('/app', $path);
        $this->assertSame('/login', $fragment);
        $this->assertNotEmpty($query['token'] ?? null);
        $this->assertNotSame('null', $query['token']);
    }

    public function test_callback_spa_reports_no_access_without_token(): void
    {
        config(['services.google.redirect_spa' => 'http://localhost:8000/api/auth/google/callback-spa']);

        User::factory()->create([
            'email' => 'nobot@example.com',
            'has_bot_access' => false,
            'access_expiry' => now()->subMonth(),
        ]);

        $this->mockSocialiteGoogleUser(['email' => 'nobot@example.com']);

        $response = $this->get('/api/auth/google/callback-spa?code=fake-code');

        $response->assertStatus(302);
        [$path, $query, $fragment] = $this->landingParts($response->headers->get('Location'));
        $this->assertSame('/app', $path);
        $this->assertSame('/login', $fragment);
        $this->assertSame('no_access', $query['google_error'] ?? null);
        $this->assertArrayNotHasKey('token', $query);
    }

    public function test_callback_spa_redirects_trashed_user_to_account_deleted_page(): void
    {
        config(['services.google.redirect_spa' => 'http://localhost:8000/api/auth/google/callback-spa']);

        $user = User::factory()->create([
            'email' => 'trashed@example.com',
            'has_bot_access' => true,
            'access_expiry' => now()->addMonth(),
        ]);
        $user->delete();

        $this->mockSocialiteGoogleUser(['email' => 'trashed@example.com']);

        $response = $this->get('/api/auth/google/callback-spa?code=fake-code');

        $response->assertStatus(302);
        $location = $response->headers->get('Location');
        $this->assertNotNull($location);
        $this->assertStringEndsWith('/account-deleted.html', $location);
    }

    public function test_website_callback_ignores_state_and_keeps_website_landing(): void
    {
        User::factory()->create([
            'email' => 'authorized@example.com',
            'has_bot_access' => true,
            'access_expiry' => now()->addMonth(),
        ]);

        $this->mockSocialiteGoogleUser(['email' => 'authorized@example.com']);

        // The audience comes from the callback address, never from
        // request input: a state parameter on the website callback
        // changes nothing.
        $response = $this->get('/api/auth/google/callback?code=fake-code&state=anything');

        $response->assertStatus(302);
        $location = $response->headers->get('Location');
        $this->assertNotNull($location);
        $this->assertStringStartsWith('https://www.aibrooklyn.net?token=', $location);
    }

    /**
     * Split a redirect Location into [path, query array, fragment] so landing
     * assertions do not depend on the test APP_URL host.
     */
    private function landingParts(?string $location): array
    {
        $this->assertNotNull($location);
        $parts = parse_url($location);
        $query = [];
        parse_str($parts['query'] ?? '', $query);

        return [$parts['path'] ?? '', $query, $parts['fragment'] ?? ''];
    }
}
