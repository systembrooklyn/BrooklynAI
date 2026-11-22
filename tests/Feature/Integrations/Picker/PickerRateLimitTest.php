<?php

namespace Tests\Feature\Integrations\Picker;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PickerRateLimitTest extends TestCase
{
    use RefreshDatabase;

    private const VALID_ORIGIN = 'https://brooklynai.com';

    private const IP = '127.0.0.1';

    /**
     * Pre-fill a named limiter's cache counter to the given attempt count.
     *
     * Laravel hashes named limiter keys using:
     * md5($limiterName . $limit->key)
     */
    private function fillLimiter(string $limiterName, string $identifier, int $attempts): void
    {
        $key = md5($limiterName . $identifier);

        RateLimiter::clear($key);

        for ($i = 0; $i < $attempts; $i++) {
            RateLimiter::hit($key, 60);
        }
    }

    public function test_picker_start_enforces_limit_per_user(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->fillLimiter('picker-start', (string) $user->id, 10);

        $response = $this->postJson('/api/picker/start');

        $response->assertStatus(429);
        $response->assertHeader('Retry-After');
        $response->assertHeader('X-RateLimit-Limit', '10');
        $response->assertHeader('X-RateLimit-Remaining', '0');
    }

    public function test_picker_start_limits_isolated_between_users(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $this->fillLimiter('picker-start', (string) $userA->id, 10);

        Sanctum::actingAs($userA);
        $responseA = $this->postJson('/api/picker/start');
        $responseA->assertStatus(429);

        Sanctum::actingAs($userB);
        $responseB = $this->postJson('/api/picker/start');
        // User B is at 0/10; the endpoint returns 409 (no drive connection),
        // not 429. The important assertion is: A's exhaustion does not affect B.
        $responseB->assertStatus(409);
    }

    public function test_picker_start_within_limit_works(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // No prefill: 10 requests must all pass through the throttle
        // (each returning 409 because no drive connection is configured —
        // but crucially NOT 429).
        for ($i = 0; $i < 10; $i++) {
            $response = $this->postJson('/api/picker/start');
            $this->assertNotSame(429, $response->status(), "Request {$i} unexpectedly hit the throttle.");
        }
    }

    public function test_picker_redeem_enforces_limit_per_user(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->fillLimiter('picker-redeem', (string) $user->id, 20);

        $response = $this->postJson('/api/picker/redeem', [
            'ticket' => str_repeat('a', 64),
        ]);

        $response->assertStatus(429);
        $response->assertHeader('Retry-After');
        $response->assertHeader('X-RateLimit-Limit', '20');
    }

    public function test_picker_redeem_limits_isolated_between_users(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $this->fillLimiter('picker-redeem', (string) $userA->id, 20);

        Sanctum::actingAs($userA);
        $responseA = $this->postJson('/api/picker/redeem', [
            'ticket' => str_repeat('a', 64),
        ]);
        $responseA->assertStatus(429);

        Sanctum::actingAs($userB);
        $responseB = $this->postJson('/api/picker/redeem', [
            'ticket' => str_repeat('a', 64),
        ]);
        // Unknown ticket → 404. Crucially: not 429 (user A's quota is not shared).
        $responseB->assertStatus(404);
    }

    public function test_picker_hosted_enforces_limit_per_ip(): void
    {
        $this->fillLimiter('picker-hosted', self::IP, 300);

        $response = $this->from(self::IP)->get('/picker/hosted?state=' . str_repeat('a', 32));

        $response->assertStatus(429);
        $response->assertHeader('Retry-After');
        $response->assertHeader('X-RateLimit-Limit', '300');
        $response->assertHeader('X-RateLimit-Remaining', '0');
    }

    public function test_picker_mobile_callback_enforces_limit_per_ip(): void
    {
        $this->fillLimiter('picker-mobile-callback', self::IP, 300);

        $response = $this->from(self::IP)->get('/api/picker/mobile/callback?state=x&code=y');

        $response->assertStatus(429);
        $response->assertHeader('Retry-After');
        $response->assertHeader('X-RateLimit-Limit', '300');
    }

    public function test_picker_mobile_return_enforces_limit_per_ip(): void
    {
        $this->fillLimiter('picker-mobile-return', self::IP, 300);

        $response = $this->from(self::IP)->get('/picker/mobile/return?rt=x');

        $response->assertStatus(429);
        $response->assertHeader('Retry-After');
        $response->assertHeader('X-RateLimit-Limit', '300');
    }

    public function test_picker_complete_enforces_limit_per_ip_with_headers(): void
    {
        config(['app.url' => self::VALID_ORIGIN]);
        $this->fillLimiter('picker-complete', self::IP, 300);

        $response = $this->from(self::IP)->postJson('/api/picker/complete', [
            'state'   => str_repeat('a', 32),
            'file_id' => 'x',
        ], ['Origin' => self::VALID_ORIGIN]);

        $response->assertStatus(429);
        $response->assertHeader('Retry-After');
        $response->assertHeader('X-RateLimit-Limit', '300');
        $response->assertHeader('X-RateLimit-Remaining', '0');
    }

    public function test_invalid_origin_is_rejected_before_throttle(): void
    {
        config(['app.url' => self::VALID_ORIGIN]);

        // Fill the picker-complete quota to exhaustion.
        $this->fillLimiter('picker-complete', self::IP, 300);

        // Send an INVALID-Origin request.
        // - Correct order (Origin first): 403, throttle never consulted.
        // - Wrong order (throttle first):  429.
        $response = $this->from(self::IP)->postJson('/api/picker/complete', [
            'state'   => str_repeat('a', 32),
            'file_id' => 'x',
        ], ['Origin' => 'https://evil.com']);

        $response->assertStatus(403);
    }

    public function test_invalid_origin_does_not_consume_quota(): void
    {
        config(['app.url' => self::VALID_ORIGIN]);

        // Start one below the limit; a single consumed attempt would push
        // the next request over the edge to 429.
        $this->fillLimiter('picker-complete', self::IP, 299);

        // Invalid-Origin request — must NOT increment the counter.
        $invalid = $this->from(self::IP)->postJson('/api/picker/complete', [
            'state'   => str_repeat('a', 32),
            'file_id' => 'x',
        ], ['Origin' => 'https://evil.com']);
        $invalid->assertStatus(403);

        // If the invalid request had consumed a slot, this next valid
        // request would be 429. It must instead reach the controller
        // (410 session-not-found, since the state does not exist).
        $valid = $this->from(self::IP)->postJson('/api/picker/complete', [
            'state'   => str_repeat('a', 32),
            'file_id' => 'x',
        ], ['Origin' => self::VALID_ORIGIN]);

        $valid->assertStatus(410);
        $this->assertNotSame(429, $valid->status());
    }

    public function test_legitimate_picker_flow_not_broken_by_limits(): void
    {
        config(['app.url' => self::VALID_ORIGIN]);

        // None of these endpoints has been pre-filled; each is a single
        // request from a fresh identity. None may return 429.
        $webUser = User::factory()->create();
        $mobileUser = User::factory()->create();

        // picker-hosted (public, IP)
        $hosted = $this->from(self::IP)->get('/picker/hosted?state=' . str_repeat('a', 32));
        $this->assertNotSame(429, $hosted->status());

        // picker-complete (public, IP, Origin-gated)
        $complete = $this->from(self::IP)->postJson('/api/picker/complete', [
            'state'   => str_repeat('a', 32),
            'file_id' => 'x',
        ], ['Origin' => self::VALID_ORIGIN]);
        $this->assertNotSame(429, $complete->status());

        // picker-mobile-callback (public, IP)
        $callback = $this->from(self::IP)->get('/api/picker/mobile/callback?state=x&code=y');
        $this->assertNotSame(429, $callback->status());

        // picker-mobile-return (public, IP)
        $return = $this->from(self::IP)->get('/picker/mobile/return?rt=x');
        $this->assertNotSame(429, $return->status());

        // picker-start (Sanctum, per-user)
        Sanctum::actingAs($webUser);
        $start = $this->postJson('/api/picker/start');
        $this->assertNotSame(429, $start->status());

        // picker-redeem (Sanctum, per-user)
        Sanctum::actingAs($mobileUser);
        $redeem = $this->postJson('/api/picker/redeem', ['ticket' => str_repeat('a', 64)]);
        $this->assertNotSame(429, $redeem->status());
    }
}
