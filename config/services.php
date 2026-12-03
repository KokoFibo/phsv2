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

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],


    // Google Analytics 4 measurement ID. Set GA_MEASUREMENT_ID= (empty) in .env to switch tracking off.
    'ga' => env('GA_MEASUREMENT_ID', 'G-JFPN8XCJ1J'),

    'browsershot' => [
        'enabled' => env('PDF_SERVER'), // null = auto-detect node_modules/puppeteer
        'node' => env('BROWSERSHOT_NODE_BINARY'),
        'npm' => env('BROWSERSHOT_NPM_BINARY'),
        'chrome' => env('BROWSERSHOT_CHROME_PATH'),
        'no_sandbox' => env('BROWSERSHOT_NO_SANDBOX', true),
    ],

];
