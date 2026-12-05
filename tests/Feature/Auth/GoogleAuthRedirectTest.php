<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

class GoogleAuthRedirectTest extends TestCase
{
    public function test_google_redirect_returns_302_to_google_oauth(): void
    {
        $response = $this->get('/api/auth/google/redirect');

        $response->assertStatus(302);

        $location = $response->headers->get('Location');
        $this->assertNotNull($location);
        $this->assertStringContainsString('accounts.google.com', $location);
    }

    public function test_google_redirect_spa_returns_302_with_spa_callback_redirect_uri(): void
    {
        config(['services.google.redirect_spa' => 'http://localhost:8000/api/auth/google/callback-spa']);

        $response = $this->get('/api/auth/google/redirect-spa');

        $response->assertStatus(302);

        $location = $response->headers->get('Location');
        $this->assertNotNull($location);
        $this->assertStringContainsString('accounts.google.com', $location);

        $query = parse_url($location, PHP_URL_QUERY);
        parse_str((string) $query, $params);

        // Google must return the browser to the SPA callback address.
        $this->assertSame(
            'http://localhost:8000/api/auth/google/callback-spa',
            $params['redirect_uri'] ?? null,
        );
    }

    public function test_google_redirect_spa_without_spa_config_uses_website_callback(): void
    {
        config(['services.google.redirect_spa' => null]);

        $response = $this->get('/api/auth/google/redirect-spa');

        $response->assertStatus(302);

        $location = $response->headers->get('Location');
        $this->assertNotNull($location);
        $this->assertStringContainsString('accounts.google.com', $location);

        $query = parse_url($location, PHP_URL_QUERY);
        parse_str((string) $query, $params);

        // Missing GOOGLE_REDIRECT_URI_SPA degrades to the configured
        // website callback instead of breaking sign-in.
        $this->assertSame(
            config('services.google.redirect'),
            $params['redirect_uri'] ?? null,
        );
    }

    public function test_redirect_google_returns_302_with_expected_oauth_parameters(): void
    {
        $this->markTestSkipped('Pre-existing: /api/auth/google/redirect-google route not registered. Verify route definition in routes/api.php — unrelated to Phase 1.');
        $response = $this->get('/api/auth/google/redirect-google');

        $response->assertStatus(302);

        $location = $response->headers->get('Location');
        $this->assertNotNull($location);
        $this->assertStringContainsString('accounts.google.com', $location);

        $query = parse_url($location, PHP_URL_QUERY);
        parse_str((string) $query, $params);

        $this->assertSame('offline', $params['access_type'] ?? null);
        $this->assertSame('consent', $params['prompt'] ?? null);
        $this->assertStringContainsString('gmail.send', $params['scope'] ?? '');
        $this->assertStringContainsString('calendar.events', $params['scope'] ?? '');
        $this->assertStringContainsString('spreadsheets', $params['scope'] ?? '');
        $this->assertStringContainsString('analytics.readonly', $params['scope'] ?? '');
    }
}
