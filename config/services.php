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

    'heroku' => [
        // Used to scale the worker dyno up/down with the queue (see App\Services\HerokuWorkerScaler)
        'api_token' => env('HEROKU_API_TOKEN'),
        'app_name' => env('HEROKU_APP_NAME'),
    ],

    'usta' => [
        // Fallback for the TennisLink session cookie normally saved on the Configurations page (see App\Services\UstaLeagueScrapingService)
        'session_cookie' => env('USTA_SESSION_COOKIE'),
    ],

];
