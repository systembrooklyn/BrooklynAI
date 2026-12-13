<?php

namespace App\Modules\Identity\Swagger;

use OpenApi\Attributes as OA;

class Identity
{
    #[OA\Post(
        path: '/api/register',
        operationId: 'auth.register',
        tags: ['Authentication'],
        summary: 'Register a new user',
        description: 'Creates a NEW user only; a duplicate email returns 422 (this endpoint never updates an existing user and never grants access on request). INTERIM — final registration behaviour is pending a backend decision: has_bot_access is server-gated, and clients must not send access_expiry as a way to obtain access or rely on it granting anything. The field is still required by current validation, so send today\'s date (computed at runtime, never a future date), but treat the returned has_bot_access as the only truth: if it is false, do not enter the app. No token is returned; log in afterwards and apply the same has_bot_access gate. Rate-limited (throttle).',
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'email', 'password', 'access_expiry'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Amr Sallam'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 255, example: 'amr@example.com', description: 'Must be unique; a duplicate email returns 422.'),
                    new OA\Property(property: 'password', type: 'string', minLength: 8, maxLength: 255, example: 'Str0ng!Passw0rd', description: 'Minimum 8 characters at registration (password reset accepts minimum 6 — validate per endpoint, do not reuse one rule).'),
                    new OA\Property(property: 'st_num', type: 'integer', nullable: true, example: null),
                    new OA\Property(property: 'access_expiry', type: 'string', format: 'date', example: '2026-12-13', description: 'Required by current validation only. INTERIM: send today\'s date computed at runtime — never a future date — and do not rely on it granting anything; access (has_bot_access) is decided server-side and final registration behaviour is pending a backend decision. The example date shows the format only — always send the actual current date computed at runtime, never copy the example value.'),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 201, description: 'User created (no token returned — log in next and gate on has_bot_access)', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'User registered successfully.'),
                    new OA\Property(property: 'data', type: 'object', properties: [
                        new OA\Property(property: 'id', type: 'integer', example: 42),
                        new OA\Property(property: 'name', type: 'string', example: 'Amr Sallam'),
                        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'amr@example.com'),
                        new OA\Property(property: 'st_num', type: 'integer', nullable: true, example: null),
                        new OA\Property(property: 'access_expiry', type: 'string', format: 'date', nullable: true, example: '2026-12-13', description: 'Echo of the stored date; not an access grant. The example date shows the format only — clients must always send the actual current date computed at runtime, never copy the example value.'),
                        new OA\Property(property: 'has_bot_access', type: 'boolean', example: false, description: 'Server-gated. If false, the account has no app access regardless of any date sent.'),
                    ]),
                ],
            )),
            new OA\Response(response: 422, description: 'Validation failed, including duplicate email', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
                    new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')), example: ['email' => ['The email has already been taken.']]),
                ],
            )),
            new OA\Response(response: 429, description: 'Too many attempts', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Too many attempts. Please try again later.'),
                ],
            )),
        ],
    )]
    public function register(): void {}

    #[OA\Post(
        path: '/api/login',
        operationId: 'auth.login',
        tags: ['Authentication'],
        summary: 'Authenticate with email and password',
        description: 'Verifies credentials and returns a Sanctum bearer token. Returns the same 401 body for every credential failure (unknown email, wrong password, soft-deleted account). Rate-limited to 5 failed attempts per email+IP per minute (429 with Retry-After). ACCESS GATE: a token is returned even when data.user.has_bot_access is false — if false, do not save the token and do not enter the app; on every start with a saved token, re-check via GET /api/user and delete the token if access is false/expired.',
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'password'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'amr@example.com'),
                    new OA\Property(property: 'password', type: 'string', example: 'Str0ng!Passw0rd'),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 200, description: 'Login successful', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Login successful.'),
                    new OA\Property(property: 'data', type: 'object', properties: [
                        new OA\Property(property: 'token', type: 'string', example: '1|aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789abcd', description: 'Sanctum bearer token. Send it as Authorization: Bearer <token>.'),
                        new OA\Property(property: 'user', ref: '#/components/schemas/User'),
                    ]),
                ],
            )),
            new OA\Response(response: 401, description: 'Invalid credentials', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Invalid credentials.'),
                ],
            )),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
            new OA\Response(response: 429, description: 'Too many attempts', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Too many attempts. Please try again later.'),
                ],
            )),
        ],
    )]
    public function login(): void {}

    #[OA\Post(
        path: '/api/password/forgot',
        operationId: 'auth.password.forgot',
        tags: ['Authentication'],
        summary: 'Request a password reset code',
        description: 'Sends a 6-digit OTP to the given email address if it belongs to an existing user. The response is identical for known and unknown emails to prevent email enumeration. The code expires in 15 minutes. Rate limited to 5 requests per email per hour and 20 requests per IP per hour.',
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 255, example: 'amr@example.com'),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 200, description: 'Reset code dispatched (or email does not exist — same response)', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: "If that email exists, we've sent a reset code."),
                ],
            )),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationErrorResponse'),
            new OA\Response(response: 429, description: 'Too many requests', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Too many requests. Please try again later.'),
                ],
            )),
        ],
    )]
    public function forgotPassword(): void {}

    #[OA\Post(
        path: '/api/password/reset',
        operationId: 'auth.password.reset',
        tags: ['Authentication'],
        summary: 'Reset password with OTP code',
        description: 'Verifies the 6-digit OTP and sets the new password. On success, all existing Sanctum tokens for the user are revoked. Returns a single generic 422 for every failure mode (missing code, expired code, used code, wrong code, or attempts exhausted). Rate limited to 20 requests per email per hour and 60 requests per IP per hour.',
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'code', 'password'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 255, example: 'amr@example.com'),
                    new OA\Property(property: 'code', type: 'string', minLength: 4, maxLength: 10, example: '482913'),
                    new OA\Property(property: 'password', type: 'string', minLength: 6, maxLength: 255, description: 'Minimum 6 characters on reset (registration requires minimum 8). Validate client-side with this endpoint rule.', example: 'Str0ng!Passw0rd'),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 200, description: 'Password reset successfully', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Password reset successful. Please log in with your new password.'),
                ],
            )),
            new OA\Response(response: 422, description: 'Invalid, expired, or exhausted reset code', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'The reset code is invalid or has expired.'),
                ],
            )),
            new OA\Response(response: 429, description: 'Too many requests', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Too many requests. Please try again later.'),
                ],
            )),
        ],
    )]
    public function resetPassword(): void {}

    #[OA\Get(
        path: '/api/user',
        operationId: 'auth.user',
        tags: ['Authentication'],
        summary: 'Get the authenticated user',
        description: 'Access-gate recheck endpoint: call on every app start when a saved token exists. If data.has_bot_access is false (or access_expiry has passed), delete the saved token and return to login with an access message.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Authenticated user returned.', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Authenticated user retrieved successfully.'),
                    new OA\Property(property: 'data', ref: '#/components/schemas/User'),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
        ],
    )]
    public function user(): void {}

    #[OA\Get(
        path: '/api/auth/google/redirect',
        operationId: 'auth.google.redirect',
        tags: ['Authentication'],
        summary: 'Begin Google login (website)',
        description: 'Browser navigation only (full-page redirect; never fetch with AJAX, never call the callback legs directly). LOGIN-ONLY consent (openid/email/profile): this grants no Gmail/Drive access — Google connections are a separate flow (POST /api/connections/google/start). No account is created; the existing account must already have has_bot_access. There is NO mobile Google login: the mobile app uses email/password only. The /app test console uses /auth/google/redirect-spa instead.',
        responses: [
            new OA\Response(response: 302, description: 'Redirect to Google OAuth', headers: [
                new OA\Header(header: 'Location', description: 'Google OAuth consent URL', schema: new OA\Schema(type: 'string')),
            ]),
        ],
    )]
    public function googleRedirect(): void {}

    #[OA\Get(
        path: '/api/auth/google/redirect-spa',
        operationId: 'auth.google.redirectSpa',
        tags: ['Authentication'],
        summary: 'Begin Google login from the SPA test console',
        description: 'TEST CONSOLE ONLY — not for the production website or mobile. Same login-only consent as /auth/google/redirect (no Gmail/Drive scopes, no account creation, has_bot_access required), but Google returns the browser to /auth/google/callback-spa, so the login lands on this server\'s /app test console instead of the website. Requires GOOGLE_REDIRECT_URI_SPA registered in Google Cloud Console; when unset, falls back to the website callback.',
        responses: [
            new OA\Response(response: 302, description: 'Redirect to Google OAuth', headers: [
                new OA\Header(header: 'Location', description: 'Google OAuth consent URL', schema: new OA\Schema(type: 'string')),
            ]),
        ],
    )]
    public function googleRedirectSpa(): void {}

    #[OA\Get(
        path: '/api/auth/google/callback',
        operationId: 'auth.google.callback',
        tags: ['Authentication'],
        summary: 'Google login callback (website)',
        description: 'Reached only by Google after /auth/google/redirect — never call directly. Landings: success redirects to the configured website with ?token=<token> (pick it up, strip the query, then GET /api/user and gate on has_bot_access); an account with no access (or unknown account) lands with ?token=null (the literal string null — show the no-access message, save nothing); a soft-deleted (trashed) account redirects to /account-deleted.html on this server.',
        responses: [
            new OA\Response(response: 302, description: 'Redirect to website with ?token=<token>, ?token=null (no access), or to /account-deleted.html (trashed account)', headers: [
                new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string')),
            ]),
            new OA\Response(response: 500, description: 'Login failed', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', example: 'Google login failed.')],
            )),
        ],
    )]
    public function googleCallback(): void {}

    #[OA\Get(
        path: '/api/auth/google/callback-spa',
        operationId: 'auth.google.callbackSpa',
        tags: ['Authentication'],
        summary: 'Google login callback for the SPA test console',
        description: 'TEST CONSOLE ONLY. Reached only by flows started at /auth/google/redirect-spa — never call directly. Same login handling as /auth/google/callback, but the browser lands on this server\'s /app test console (/app?token=<token>#/login) on success or /app?google_error=no_access#/login when the account has no access; a trashed account redirects to /account-deleted.html.',
        responses: [
            new OA\Response(response: 302, description: 'Redirect to the test console with token or google_error', headers: [
                new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string')),
            ]),
            new OA\Response(response: 500, description: 'Login failed', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'error', type: 'string', example: 'Google login failed.')],
            )),
        ],
    )]
    public function googleCallbackSpa(): void {}

    #[OA\Post(
        path: '/api/logout',
        operationId: 'auth.logout',
        tags: ['Authentication'],
        summary: 'Revoke the current Sanctum token',
        description: 'Revokes only the token presented with this request (other sessions keep working). Client rule: delete the saved token and go to login on ANY outcome, including 401, with no error text.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Logged out; current token revoked.', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Logged out successfully.')],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
        ],
    )]
    public function logout(): void {}

    #[OA\Post(
        path: '/api/account/deactivate',
        operationId: 'auth.deactivate',
        tags: ['Authentication'],
        summary: 'Deactivate (soft-delete/trash) the authenticated account and revoke all its tokens',
        description: 'The account is trashed (soft-deleted), not permanently erased, and all Sanctum tokens are revoked. Afterwards email/password login fails as invalid credentials and Google login redirects to /account-deleted.html. There is no client-facing restore endpoint.',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/AcceptLanguage'),
        ],
        requestBody: new OA\RequestBody(required: false, content: new OA\JsonContent(
            properties: [new OA\Property(property: 'reason', type: 'string', nullable: true, example: 'No longer needed.')],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Account deactivated; all tokens revoked.', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Account deactivated successfully.')],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
        ],
    )]
    public function deactivate(): void {}
}

