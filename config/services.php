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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'deepseek' => [
        'key' => env('DEEPSEEK_API_KEY'),
        'key2' => env('DEEPSEEK_API_KEY_2'),
        'endpoint' => 'https://api.deepseek.com/v1/summarize',
        'timeout' => 15,
    ],

    'kimi' => [
        'key' => env('KIMI_API_KEY'),
        'endpoint' => 'https://api.kimi.ai/v1/summarize',
        'timeout' => 15,
    ],

    'decolecta' => [
        'token' => env('DECOLECTA_TOKEN'),
    ],

    'apachiy' => [
        'token' => env('APACHIY_TOKEN'),
        'whatsapp_token' => env('APACHIY_WHATSAPP_TOKEN'),
        'url' => env('APACHIY_URL', 'https://apachiy.mytems.cloud'),
        'timeout' => (int) env('APACHIY_TIMEOUT', 20),
        'whatsapp_timeout' => (int) env('APACHIY_WHATSAPP_TIMEOUT', 60),
    ],
];
