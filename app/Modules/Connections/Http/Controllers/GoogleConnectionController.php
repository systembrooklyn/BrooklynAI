<?php

namespace App\Modules\Connections\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Connections\Application\Actions\HandleGoogleCallbackAction;
use App\Modules\Connections\Application\Actions\ReconnectConnectionAction;
use App\Modules\Connections\Application\Actions\StartGoogleConnectionAction;
use App\Modules\Connections\Core\Entities\OAuthState;
use App\Modules\Connections\Core\Exceptions\ConnectionNotFoundException;
use App\Modules\Connections\Core\Exceptions\OAuthException;
use App\Modules\Connections\Core\Repositories\OAuthStateRepository;
use App\Modules\Connections\Http\Requests\ReconnectGoogleConnectionRequest;
use App\Modules\Connections\Http\Requests\StartGoogleConnectionRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class GoogleConnectionController extends Controller
{
    private const HEADER_CLIENT_PLATFORM = 'X-Client-Platform';

    public function start(
        StartGoogleConnectionRequest $request,
        StartGoogleConnectionAction $action,
    ): JsonResponse {
        $capability = $request->filled('capability')
            ? (string) $request->input('capability')
            : null;

        $platform = $this->resolveRequestedPlatform($request);

        $url = $action->execute(
            userId: (int) $request->user()->id,
            capability: $capability,
            platform: $platform,
        );

        return response()->json([
            'redirect_url' => $url,
        ]);
    }

    /**
     * Reconnect an existing connection: start a fresh OAuth flow for
     * the same connection's capabilities. The callback upserts by
     * (user, provider, external account), so the existing connection
     * row is updated in place and workflows keep referencing it by id.
     *
     * `capability` is optional: when omitted it is derived from the
     * connection's granted scopes (first capability they authorise).
     * The platform header works exactly as on start.
     */
    public function reconnect(
        ReconnectGoogleConnectionRequest $request,
        int $id,
        ReconnectConnectionAction $action,
    ): JsonResponse {
        $capability = $request->filled('capability')
            ? (string) $request->input('capability')
            : null;

        try {
            $result = $action->execute(
                userId: (int) $request->user()->id,
                connectionId: $id,
                capability: $capability,
                platform: $this->resolveRequestedPlatform($request),
            );
        } catch (ConnectionNotFoundException) {
            return response()->json([
                'message' => __('connections::messages.not_found'),
            ], 404);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'error' => 'no_reconnectable_capability',
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json($result);
    }

    public function callback(Request $request, HandleGoogleCallbackAction $action): Response
    {
        $stateParam = $request->query('state');
        $codeParam  = $request->query('code');

        // Resolve the state row once. The platform stored on the row
        // determines the redirect target.
        $state = is_string($stateParam) && $stateParam !== ''
            ? app(OAuthStateRepository::class)->findByState($stateParam)
            : null;

        $redirectBase = $this->resolveRedirectBase($state);
        $isMobile = $state !== null && $state->isMobile();

        if ($redirectBase === null) {
            // Configuration error. Do not leak internal details.
            return response()->json(['error' => 'server_misconfigured'], 500);
        }

        if (! is_string($stateParam) || $stateParam === '') {
            return $this->failureRedirect($redirectBase, $isMobile, 'oauth_state_invalid');
        }

        if (! is_string($codeParam) || $codeParam === '') {
            return $this->failureRedirect($redirectBase, $isMobile, 'oauth_code_exchange_failed');
        }

        try {
            $action->execute($codeParam, $stateParam);
        } catch (OAuthException $e) {
            return $this->failureRedirect($redirectBase, $isMobile, $e->errorCode());
        } catch (Throwable) {
            return $this->failureRedirect($redirectBase, $isMobile, 'oauth_connection_failed');
        }

        return $this->successRedirect($redirectBase, $isMobile);
    }

    /**
     * Read the X-Client-Platform header. Only the exact values
     * "mobile" and "spa" (case-insensitive, trimmed) are recognised.
     * Every other value — including a missing header — falls back
     * to web, so existing clients see no change.
     */
    private function resolveRequestedPlatform(Request $request): string
    {
        $value = $request->header(self::HEADER_CLIENT_PLATFORM);

        if (is_string($value)) {
            $normalized = strtolower(trim($value));

            if ($normalized === OAuthState::PLATFORM_MOBILE) {
                return OAuthState::PLATFORM_MOBILE;
            }

            if ($normalized === OAuthState::PLATFORM_SPA) {
                return OAuthState::PLATFORM_SPA;
            }
        }

        return OAuthState::PLATFORM_WEB;
    }

    /**
     * Look up the base redirect URL from the state's platform. Unknown
     * or missing state defaults to web. The SPA platform lands on
     * connections.frontend_redirect_spa; when that is not configured
     * it falls back to the web redirect, so deploying this code
     * before setting the env var changes nothing.
     */
    private function resolveRedirectBase(?OAuthState $state): ?string
    {
        $platform = $state?->platform ?? OAuthState::PLATFORM_WEB;

        if ($platform === OAuthState::PLATFORM_SPA) {
            $spaValue = config('connections.frontend_redirect_spa');

            if (is_string($spaValue) && $spaValue !== '') {
                return $spaValue;
            }
        }

        $key = $platform === OAuthState::PLATFORM_MOBILE
            ? 'connections.frontend_redirect_mobile'
            : 'connections.frontend_redirect';

        $value = config($key);

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function successRedirect(string $base, bool $isMobile): Response
    {
        if ($isMobile) {
            return redirect()->away($this->appendQuery($base, 'status', 'success'));
        }

        // Web behaviour is preserved: ?status=connected
        return redirect()->away($this->appendQuery($base, 'status', 'connected'));
    }

    private function failureRedirect(string $base, bool $isMobile, string $errorCode): Response
    {
        if ($isMobile) {
            $url = $this->appendQuery($base, 'status', 'failed');
            $url = $this->appendQuery($url, 'error', $errorCode);

            return redirect()->away($url);
        }

        // Web behaviour is preserved: ?error=<code>
        return redirect()->away($this->appendQuery($base, 'error', $errorCode));
    }

    private function appendQuery(string $base, string $key, string $value): string
    {
        $separator = str_contains($base, '?') ? '&' : '?';

        return $base.$separator.rawurlencode($key).'='.rawurlencode($value);
    }
}
