<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * HTTP Basic Auth gate for the /app SPA test console.
 *
 * Active only when BOTH config('app.spa_basic_auth_user') and
 * config('app.spa_basic_auth_password') are non-empty (env
 * SPA_BASIC_AUTH_USER / SPA_BASIC_AUTH_PASSWORD). Production sets
 * them so the public cannot open the test console; local testing
 * leaves them unset and the console stays open as before.
 *
 * This gate protects only the /app shell routes it is attached to.
 * API authentication (Sanctum bearer token) is unchanged, and no
 * session login is introduced.
 */
final class SpaBasicAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $expectedUser = (string) config('app.spa_basic_auth_user');
        $expectedPassword = (string) config('app.spa_basic_auth_password');

        if ($expectedUser === '' || $expectedPassword === '') {
            return $next($request);
        }

        $user = (string) $request->getUser();
        $password = (string) $request->getPassword();

        $userMatches = hash_equals($expectedUser, $user);
        $passwordMatches = hash_equals($expectedPassword, $password);

        if (! $userMatches || ! $passwordMatches) {
            return response('Authentication required.', 401, [
                'WWW-Authenticate' => 'Basic realm="BrooklynAI test console"',
            ]);
        }

        return $next($request);
    }
}
