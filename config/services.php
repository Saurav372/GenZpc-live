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

    'payu' => ['key' => env('PAYU_TEST_KEY'), 'salt' => env('PAYU_TEST_SALT')],
    'elasticsearch' => ['url' => env('ELASTICSEARCH_URL'), 'index' => env('ELASTICSEARCH_INDEX', 'genzpc_products'), 'api_key' => env('ELASTICSEARCH_API_KEY')],
    'shiprocket' => ['user' => env('SHIPROCKET_USER'), 'password' => env('SHIPROCKET_PASSWORD'), 'pin' => env('SHIPROCKET_PICKUP_PIN')],
    'whatsapp' => ['phone' => env('WHATSAPP_PHONE_ID'), 'token' => env('WHATSAPP_TOKEN'), 'template' => env('WHATSAPP_TEMPLATE'), 'language' => env('WHATSAPP_LANGUAGE', 'en_US'), 'version' => env('WHATSAPP_VERSION', 'v25.0')],
    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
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
