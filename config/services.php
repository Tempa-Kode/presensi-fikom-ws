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

    'siak' => [
        'url' => env('API_SIAK_URL'),
        // API_SIAK_USEERNAME is kept as a temporary fallback for the existing .env.
        'username' => env('API_SIAK_USERNAME'),
        'password' => env('API_SIAK_PASSWORD'),
        'login_path' => env('API_SIAK_LOGIN_PATH', '/login'),
        'timeout' => (int) env('API_SIAK_TIMEOUT', 15),
        'token_cache_key' => env('API_SIAK_TOKEN_CACHE_KEY', 'siak.access_token'),
    ],

];
