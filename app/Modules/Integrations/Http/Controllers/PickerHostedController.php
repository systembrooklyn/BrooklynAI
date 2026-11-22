<?php

namespace App\Modules\Integrations\Http\Controllers;

use App\Http\Controllers\Controller;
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
     * Renders the Web Blade page. The nonce is the sole auth for this
     * endpoint. The state row must be present, unconsumed, unexpired, and
     * of the WEB platform. Response headers are set here because the page
     * carries a short-lived credential in the URL.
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
            || ! $session->isWeb()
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
        ]);

        return $response
            ->header('Cache-Control', 'no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
