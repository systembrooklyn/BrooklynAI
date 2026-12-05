<?php

namespace App\Modules\Integrations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Integrations\Core\Entities\PickerSession;
use App\Modules\Integrations\Core\Repositories\PickerSessionRepository;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final class PickerHostedController extends Controller
{
    /**
     * GET /picker/hosted?state=<nonce>
     *
     * Renders the hosted Picker page. The nonce is the sole auth for
     * this endpoint. The state row must be present, unconsumed,
     * unexpired, and of a hosted platform (web or spa). Response
     * headers are set here because the page carries a short-lived
     * credential in the URL.
     *
     * The page replies (postMessage) to exactly one origin, chosen
     * by the session's platform:
     *  - web: config('app.frontend_url') (FRONTEND_URL), the real
     *    website origin — unchanged behaviour;
     *  - spa: this server's own origin (APP_URL), where the /app
     *    test console runs.
     * No other origin is ever trusted, and the choice is made
     * server-side from the session row, never from request input.
     *
     * This endpoint never consumes the session — a MOBILE session is
     * rejected with the same 410 error view as a missing/consumed/expired
     * one, which cannot invalidate the mobile session for its own
     * legitimate consumer.
     */
    public function show(Request $request, PickerSessionRepository $sessions): View|SymfonyResponse
    {
        $state = (string) $request->query('state', '');
        $session = $state !== ''
            ? $sessions->findByNonceHash(hash('sha256', $state))
            : null;

        if ($session === null
            || $session->isConsumed()
            || $session->isExpired(new \DateTimeImmutable)
            || ! $session->isHosted()
        ) {
            return response()->view('integrations::picker.error', [], 410)
                ->header('Cache-Control', 'no-store')
                ->header('Referrer-Policy', 'no-referrer');
        }

        $response = response()->view('integrations::picker.hosted', [
            'state' => $state,
            'clientId' => (string) config('services.google.client_id'),
            'apiKey' => (string) config('services.google.picker_api_key'),
            'projectNumber' => (string) config('services.google.picker_project_number'),
            'resourceType' => $session->resourceType,
            'expectedOrigin' => $this->expectedOriginFor($session),
        ]);

        return $response
            ->header('Cache-Control', 'no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    /**
     * The single origin the hosted page may postMessage to, with the
     * same strict validation the Blade page applied before: absolute
     * http(s) URL, no credentials, no query/fragment, no path, HTTPS
     * in production. Misconfiguration fails loudly (500) instead of
     * silently trusting a wrong origin.
     */
    private function expectedOriginFor(PickerSession $session): string
    {
        $isSpa = $session->isSpa();

        $configured = $isSpa
            ? config('app.url')
            : config('app.frontend_url');

        $label = $isSpa ? 'APP_URL' : 'FRONTEND_URL';

        if (empty($configured) || ! is_string($configured)) {
            throw new \RuntimeException($label.' is not configured.');
        }

        $url = trim($configured);

        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            throw new \RuntimeException($label.' must be a valid absolute URL.');
        }

        $parts = parse_url($url);

        if (! $parts || ! isset($parts['scheme'], $parts['host'])) {
            throw new \RuntimeException($label.' must be a valid absolute URL.');
        }

        if (! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            throw new \RuntimeException($label.' must use HTTP or HTTPS scheme.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new \RuntimeException($label.' must not contain credentials.');
        }

        if (isset($parts['query']) || isset($parts['fragment'])) {
            throw new \RuntimeException($label.' must not contain query strings or fragments.');
        }

        // APP_URL may carry no path in this deployment; FRONTEND_URL
        // allows no path or exactly "/" only. This catches malformed
        // origins like "//".
        if (isset($parts['path']) && $parts['path'] !== '/' && $parts['path'] !== '') {
            throw new \RuntimeException($label.' must not contain a path.');
        }

        if (app()->environment('production') && strtolower($parts['scheme']) !== 'https') {
            throw new \RuntimeException($label.' must use HTTPS in production.');
        }

        return strtolower($parts['scheme']).'://'.strtolower($parts['host']).
            (isset($parts['port']) ? ':'.$parts['port'] : '');
    }
}
