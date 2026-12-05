<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
        'connections_redirect' => env('GOOGLE_CONNECTIONS_REDIRECT_URI'),
        // Hosted Picker —
        // picker_api_key + picker_project_number are consumed by the Web
        //   Blade page (GIS + JavaScript Picker).
        // picker_mobile_client_id + picker_mobile_client_secret are consumed
        //   by CreatePickerSessionAction and the mobile OAuth callback.
        // The mobile client is a separate Web-application OAuth client,
        //   distinct from the standard connection client above.
        'picker_api_key' => env('GOOGLE_PICKER_API_KEY'),
        'picker_project_number' => env('GOOGLE_PICKER_PROJECT_NUMBER'),
        'picker_mobile_client_id' => env('GOOGLE_PICKER_MOBILE_CLIENT_ID'),
        'picker_mobile_client_secret' => env('GOOGLE_PICKER_MOBILE_CLIENT_SECRET'),
        'redirect_spa' => env('GOOGLE_REDIRECT_URI_SPA'),
    ],

    // config/services.php
    // ... other services

    'meta' => [
        'app_id' => env('META_APP_ID'),
        'app_secret' => env('META_APP_SECRET'),
        'redirect_uri' => env('META_REDIRECT_URI'),
        'access_token' => env('META_ACCESS_TOKEN'),
        'lead_form_id' => env('META_LEAD_FORM_ID'),
        'verify_token' => env('META_VERIFY_TOKEN'),
    ],

    'facebook' => [
        'client_id' => env('META_APP_ID'),
        'client_secret' => env('META_APP_SECRET'),
        'redirect' => env('META_REDIRECT_URI'),

    ],
];
