<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    /*
    | Stateless Python analytics service (see /analytics). Requests are HMAC-signed
    | with the shared secret; results are cached per school for `cache_minutes`.
    */
    'analytics' => [
        'url' => env('ANALYTICS_URL', 'http://127.0.0.1:8100'),
        'secret' => env('ANALYTICS_SHARED_SECRET'),
        'timeout' => (int) env('ANALYTICS_TIMEOUT', 10),
        'cache_minutes' => (int) env('ANALYTICS_CACHE_MINUTES', 10),
    ],

    /*
    | PDFs (App\Services\Pdf\Contracts\PdfRenderer), made in queued jobs. browsershot needs
    | Node, the `puppeteer` package and a Chromium on the server; fake is for tests.
    */
    'pdf' => [
        'driver' => env('PDF_DRIVER', 'browsershot'),
        'node' => env('PDF_NODE_BINARY'),
        'node_modules' => env('PDF_NODE_MODULES'),
        'chrome' => env('PDF_CHROME_PATH'),
        'no_sandbox' => (bool) env('PDF_NO_SANDBOX', false),
        'timeout' => (int) env('PDF_TIMEOUT', 60),
    ],

    /*
    | Machine translation (App\Services\Localization\Contracts\MachineTranslator), used only by
    | php artisan lang:translate to fill missing texts in lang/*.json, never while serving a
    | page. budget: most characters sent in one run.
    */
    'translation' => [
        'driver' => env('TRANSLATION_DRIVER', 'deepl'),
        'budget' => (int) env('TRANSLATION_BUDGET', 200000),
        'deepl' => [
            'key' => env('DEEPL_API_KEY'),
            'url' => env('DEEPL_API_URL', 'https://api-free.deepl.com'),
        ],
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

];
