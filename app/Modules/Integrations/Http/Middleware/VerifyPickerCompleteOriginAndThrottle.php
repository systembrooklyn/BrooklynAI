<?php

namespace App\Modules\Integrations\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces Origin validation BEFORE the `picker-complete` rate limiter.
 *
 * Why a composite middleware exists:
 *   Laravel's SortedMiddleware reorders route middleware using a priority
 *   list. `ThrottleRequests` is on that list; `VerifyPickerCompleteOrigin`
 *   is not. Attaching them separately with `->middleware([Origin::class,
 *   'throttle:picker-complete'])` therefore executes throttle FIRST at
 *   runtime, which means 300 invalid-Origin requests per minute from a
 *   shared IP can exhaust that IP's throttle budget without ever reaching
 *   Origin validation — a shared-IP denial-of-service against legitimate
 *   users. Composing the two inside one middleware removes the ordering
 *   from SortedMiddleware's control: Origin is invoked first, and the
 *   throttle is only reached if Origin returns a passing response.
 *
 * Why delegate to ThrottleRequests rather than reimplementing throttle:
 *   The framework's middleware already produces the standard 429 response
 *   headers (`Retry-After`, `X-RateLimit-Limit`, `X-RateLimit-Remaining`)
 *   and uses the framework-canonical cache key (`<limiterName>:<by-value>`
 *   because RateLimiter::shouldHashKeys() is not enabled in this app).
 *   Delegating keeps the wire behavior byte-identical to attaching
 *   `throttle:picker-complete` directly.
 */
final class VerifyPickerCompleteOriginAndThrottle
{
    public function __construct(
        private readonly VerifyPickerCompleteOrigin $origin,
        private readonly ThrottleRequests $throttle,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $this->origin->handle($request, function (Request $request) use ($next) {
            return $this->throttle->handle($request, $next, 'picker-complete');
        });
    }
}
