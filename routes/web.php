<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| BrooklynAI visual frontend (Vue 3 + Tailwind SPA, dev / API verification)
|--------------------------------------------------------------------------
|
| These routes serve ONE Blade shell (app.spa) only. They do NOT implement
| any API: the SPA talks to the real backend APIs from JavaScript, using
| the Sanctum bearer token stored by the login view
| (see public/brooklynai/js/api.js). API responses stay JSON — nothing
| here converts them to views.
|
| Routing inside the SPA is hash-based (#/workflows, #/workflows/2, ...),
| so every /app/* URL serves the same shell and the SPA resolves the
| view. Old Blade page URLs (/app/login, /app/workflows/2/editor, ...)
| keep working: the shell loads and the SPA maps the path to its route.
|
| Auth guard note (verified against the backend): the API is bearer-token
| only — there is no session/CSRF login for /api/*. The shell therefore
| cannot be protected server-side by auth:sanctum, because the token
| lives in the browser (localStorage). The SPA checks for a token and
| shows the login view when missing, and the API itself still enforces
| ownership (other users' resources return 404, Picker attach returns
| 403 workflow_not_owned). Do not "fix" this by adding a session login —
| that would change backend auth behaviour.
*/

Route::get('/', fn() => redirect('/app'));

Route::view('/app/{any?}', 'app.spa')
    ->where('any', '.*')
    ->middleware(\App\Http\Middleware\SpaBasicAuth::class)
    ->name('app.spa');
