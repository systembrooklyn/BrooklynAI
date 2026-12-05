<?php

/*
|--------------------------------------------------------------------------
| BrooklynAI Frontend (visual API verification console)
|--------------------------------------------------------------------------
|
| Centralised API configuration for the Blade frontend. The API base URL
| is NEVER hardcoded in Blade files or JavaScript — every request goes
| through `window.BROOKLYNAI.apiBaseUrl`, which is rendered from here.
|
|   FRONTEND_API_BASE_URL=http://localhost:8000/api   (local dev)
|   FRONTEND_API_BASE_URL=https://your-live-domain.com/api   (production)
|
| Fallback: only when APP_ENV=local do we fall back to
| http://localhost:8000/api. In any other environment, when the variable
| is not set, we fall back to APP_URL + '/api' — and if APP_URL itself
| is unset, the frontend shows a configuration error instead of silently
| pointing at localhost. No secrets are ever exposed through this file.
|
| NOTE: never call app()->environment() inside a config file — config
| files load before the application container is ready, and it crashes
| boot with "Target class [env] does not exist". Use env('APP_ENV').
|
| OAuth note (backend, not this file): the Google connection callback
| redirects to `config('connections.frontend_redirect')`, i.e. env
| FRONTEND_CONNECTIONS_REDIRECT. Set it to the connections page of
| THIS frontend, e.g.:
|   FRONTEND_CONNECTIONS_REDIRECT=http://localhost:8000/app/connections
| If it is empty the backend callback returns 500 `server_misconfigured`.
| The hosted Picker page additionally requires `config('app.frontend_url')`
| (env FRONTEND_URL) to equal this app's origin.
|
*/

$envBase = env('FRONTEND_API_BASE_URL');

if ($envBase) {
    $apiBase = rtrim($envBase, '/');
} elseif (env('APP_ENV', 'production') === 'local') {
    $apiBase = 'http://localhost:8000/api';
} else {
    $appUrl = rtrim((string) env('APP_URL', ''), '/');
    $apiBase = $appUrl !== '' ? $appUrl.'/api' : '';
}

return [
    'api_base_url' => $apiBase,
    // Public origin of this frontend (used for Picker postMessage checks).
    'app_url' => rtrim((string) env('APP_URL', 'http://localhost:8000'), '/'),
];
