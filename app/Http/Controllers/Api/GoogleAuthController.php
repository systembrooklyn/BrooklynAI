<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class GoogleAuthController extends Controller
{
    /**
     * Redirect for general Google authentication (login only).
     *
     * Batch 1: the old redirectgoogle() method is deleted. It requested
     * full Drive, full Sheets, full Docs and calendar.readonly in one
     * consent, bypassing CapabilityScopeMap, and used stateless().
     * Google connections must now go through the Connections module
     * (StartGoogleConnectionAction), which enforces the §7 allowlist.
     * This login-only redirect requests no extra scopes.
     *
     * This is the website entry point: Google returns the browser to
     * /api/auth/google/callback, so the login lands on the real
     * website exactly as before.
     */
    public function redirect()
    {
        return Socialite::driver('google')
            ->stateless()->redirect();
    }

    /**
     * Redirect for Google login started from the SPA test console.
     *
     * Same login-only flow as redirect(), but Google is told to
     * return the browser to the SPA callback address
     * (GOOGLE_REDIRECT_URI_SPA → /api/auth/google/callback-spa,
     * registered in Google Cloud Console). The callback address is
     * what makes the landing audience-aware: test-view sign-ins land
     * on this server's own /app test console, website sign-ins keep
     * the historical website landing byte for byte. No account
     * creation, has_bot_access still required at the callback.
     *
     * When GOOGLE_REDIRECT_URI_SPA is not configured, this falls
     * back to the website callback, so a missing env value degrades
     * to the old behaviour instead of breaking sign-in.
     */
    public function redirectSpa()
    {
        $driver = Socialite::driver('google')->stateless();

        $spaRedirect = trim((string) config('services.google.redirect_spa'));
        if ($spaRedirect !== '') {
            $driver->redirectUrl($spaRedirect);
        }

        return $driver->redirect();
    }

    /**
     * Handle the Google callback for website sign-ins.
     */
    public function callback(Request $request)
    {
        return $this->handleGoogleCallback(false);
    }

    /**
     * Handle the Google callback for test-console sign-ins. Google
     * reaches this address only for flows started by redirectSpa(),
     * so the audience is known from the route itself.
     */
    public function callbackSpa(Request $request)
    {
        return $this->handleGoogleCallback(true);
    }

    /**
     * Shared login handling for both callback addresses. The token
     * exchange must present the same redirect_uri the flow started
     * with, so the SPA track overrides Socialite's redirect URL
     * with the SPA callback address.
     */
    private function handleGoogleCallback(bool $fromSpa)
    {
        try {
            $driver = Socialite::driver('google')->stateless();

            if ($fromSpa) {
                $spaRedirect = trim((string) config('services.google.redirect_spa'));
                if ($spaRedirect !== '') {
                    $driver->redirectUrl($spaRedirect);
                }
            }

            $googleUser = $driver->user();

            // Batch 1: look up by google_id first. The old code looked
            // up by email only, so an account could be taken over if
            // the email was reused/changed at Google. Fall back to
            // email only when that user has no google_id linked yet.
            $user = User::withTrashed()->where('google_id', $googleUser->id)->first();

            if ($user === null) {
                $byEmail = User::withTrashed()->where('email', $googleUser->email)->first();
                if ($byEmail !== null && $byEmail->google_id === null) {
                    $user = $byEmail;
                }
            }

            if ($user && $user->trashed()) {
                return redirect()->away(url('/account-deleted.html'));
            }

            if (! $user || ! $user->has_bot_access) {
                // No access: the website track gets token=<redacted>
                // (unchanged behaviour); the SPA track gets a readable
                // flag the test console turns into a message. Google
                // login still creates no accounts and still requires
                // has_bot_access.
                return redirect()->away($this->googleLoginLanding(null, $fromSpa));
            }

            // Tokens are stored encrypted via User::$casts (Batch 1).
            // google_token_expires_at is null when Google gives no expiry.
            $user->update([
                'name' => $googleUser->name,
                'google_id' => $googleUser->id,
                'avatar' => $googleUser->avatar ?? null,
                'google_access_token' => $googleUser->token,
                'google_refresh_token' => $googleUser->refreshToken ?? $user->google_refresh_token,
                'google_token_expires_at' => $googleUser->expiresIn
                    ? now()->addSeconds($googleUser->expiresIn)
                    : $user->google_token_expires_at,
            ]);

            $token = $user->createToken($user->name)->plainTextToken;

            // Success: the website track receives ?token= exactly as
            // before. The SPA track lands on this server's /app test
            // console, whose login page picks the token up, fetches
            // GET /api/user, strips the query, and goes to the
            // dashboard.
            return redirect()->away($this->googleLoginLanding($token, $fromSpa));
        } catch (\Exception $e) {
            // Batch 1: never return exception message/file/line to the
            // client. Log server-side with a generic response instead.
            Log::error('Google Login Error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'error' => __('identity::messages.login_failed'),
            ], 500);
        }
    }

    /**
     * Landing URL after Google login, per audience.
     *
     * Website track (default, unchanged): the real website reads
     * ?token= at config('app.google_login_url') (env
     * GOOGLE_LOGIN_URL), defaulting to https://www.aibrooklyn.net,
     * with token=<redacted> when the account has no access.
     *
     * SPA track (callback-spa address): lands on this server's own
     * test console, derived from APP_URL — the same origin that
     * served /app — with ?token= on success or
     * ?google_error=no_access when the account has no access. The
     * #/login fragment matters for the SPA: the /app/login path
     * mapping would drop the query, and plain /app would mount the
     * dashboard first, whose unauthenticated calls could clear the
     * session mid-pickup.
     *
     * Both landings are fixed server-side; no request input can
     * influence the destination.
     */
    private function googleLoginLanding(?string $token, bool $fromSpa): string
    {
        if ($fromSpa) {
            $query = $token === null
                ? ['google_error' => 'no_access']
                : ['token' => $token];

            return rtrim((string) config('app.url'), '/').'/app?'.http_build_query($query).'#/login';
        }

        $siteUrl = trim((string) config('app.google_login_url'));
        if ($siteUrl === '') {
            $siteUrl = 'https://www.aibrooklyn.net';
        }

        return rtrim($siteUrl, '/').'?token='.urlencode($token ?? 'null');
    }

    /**
     * Log the user out (revoke the current token only).
     */
    public function logout(Request $request)
    {
        $current = $request->user()->currentAccessToken();

        if ($current !== null) {
            $current->delete();
        } else {
            $request->user()->tokens()->delete();
        }

        return response()->json([
            'message' => __('identity::messages.logout_success'),
        ]);
    }

    /**
     * Deactivate (soft-delete) the authenticated user's account.
     */
    public function deactivateAccount(Request $request)
    {
        $user = $request->user();

        if ($request->filled('reason')) {
            $reason = $request->string('reason')->trim();
            Log::info("User {$user->email} deactivated account.");
            $user->deactivation_reason = (string) $reason;
            $user->save();
        }

        $user->delete();
        $user->tokens()->delete();

        return response()->json([
            'message' => __('identity::messages.account_deactivated'),
        ]);
    }
}
