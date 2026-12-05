<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Web frontend redirect target
    |--------------------------------------------------------------------------
    |
    | Used for the default (web) OAuth connection flow. Kept on the original
    | env var FRONTEND_CONNECTIONS_REDIRECT for backward compatibility with
    | existing deployments.
    |
    */

    'frontend_redirect' => env('FRONTEND_CONNECTIONS_REDIRECT'),

    /*
    |--------------------------------------------------------------------------
    | Mobile deeplink redirect target
    |--------------------------------------------------------------------------
    |
    | Used when the OAuth start request carries the X-Client-Platform: mobile
    | header. The value is the base URL of the mobile app's deeplink. Query
    | parameters (?status=...&error=...) are appended by the callback.
    |
    | Example: brooklynai://connections/google
    |
    */

    'frontend_redirect_mobile' => env('FRONTEND_CONNECTIONS_REDIRECT_MOBILE'),

    /*
    |--------------------------------------------------------------------------
    | SPA test console redirect target
    |--------------------------------------------------------------------------
    |
    | Used when the OAuth start request carries the X-Client-Platform: spa
    | header (the /app test console). Point it at the test console's
    | connections page on THIS server, e.g.
    | https://sea-turtle-app-vshwt.ondigitalocean.app/app/connections
    | locally http://localhost:8000/app/connections. The callback
    | appends ?status=connected / ?error=<code> exactly as on web,
    | and the SPA connections page reports both. When unset, SPA
    | flows fall back to the web redirect above.
    |
    */

    'frontend_redirect_spa' => env('FRONTEND_CONNECTIONS_REDIRECT_SPA'),
];
