<?php

namespace App\Modules\Integrations\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class VerifyPickerCompleteOrigin
{
    public function handle(Request $request, Closure $next): Response
    {
        $expectedUrl = rtrim((string) config('app.url'), '/');
        $expectedOrigin = $this->extractOrigin($expectedUrl, false);

        if ($expectedOrigin === null) {
            return response()->json(['error' => 'server_misconfigured'], 500);
        }

        $origin = $request->headers->get('Origin');

        if ($origin !== null) {
            // Origin header must be a strict origin (scheme + host + optional port)
            $candidateOrigin = $this->extractOrigin($origin, true);
            if ($candidateOrigin === null) {
                return response()->json(['error' => 'origin_not_allowed'], 403);
            }
        } else {
            // Fallback to Referer, which may contain paths and queries
            $referer = $request->headers->get('Referer');
            if ($referer === null) {
                return response()->json(['error' => 'origin_not_allowed'], 403);
            }

            $candidateOrigin = $this->extractOrigin($referer, false);
            if ($candidateOrigin === null) {
                return response()->json(['error' => 'origin_not_allowed'], 403);
            }
        }

        if ($candidateOrigin !== $expectedOrigin) {
            return response()->json(['error' => 'origin_not_allowed'], 403);
        }

        return $next($request);
    }

    private function extractOrigin(string $url, bool $strict): ?string
    {
        // 1. Reject whitespace
        if (preg_match('/\s/', $url) === 1) {
            return null;
        }

        // 2. Validate absolute URL
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($url);
        if (!$parts || !isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        // 3. HTTP/HTTPS only
        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        // 4. No user/pass
        if (isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        // 5. Strict rules (Origin header must not contain path, query, or fragment)
        if ($strict) {
            if (isset($parts['query']) || isset($parts['fragment']) || isset($parts['path'])) {
                return null;
            }
        }

        // 6. Construct normalized origin
        $host = strtolower($parts['host']);
        $port = $parts['port'] ?? null;

        if ($scheme === 'https' && ($port === null || $port === 443)) {
            return "https://{$host}";
        }
        if ($scheme === 'http' && ($port === null || $port === 80)) {
            return "http://{$host}";
        }

        return "{$scheme}://{$host}:{$port}";
    }
}
