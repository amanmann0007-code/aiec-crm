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
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'google_chat' => [
        'webhook' => env('GOOGLE_CHAT_WEBHOOK'),
        'verify_ssl' => env('GOOGLE_CHAT_VERIFY_SSL', false),
    ],

    'google_gmail' => [
        'client_id' => env('GOOGLE_GMAIL_CLIENT_ID', env('GOOGLE_CLIENT_ID')),
        'client_secret' => env('GOOGLE_GMAIL_CLIENT_SECRET', env('GOOGLE_CLIENT_SECRET')),
        'refresh_token' => env('GOOGLE_GMAIL_REFRESH_TOKEN', env('GOOGLE_REFRESH_TOKEN')),
        'sender_email' => env('GOOGLE_GMAIL_SENDER_EMAIL', env('GMAIL_USER', env('MAIL_FROM_ADDRESS'))),
    ],

    'whatsapp' => [
        'enabled' => env('WHATSAPP_ENABLED', false),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'graph_api_version' => env('WHATSAPP_GRAPH_API_VERSION', 'v27.0'),
        'registration_template' => env('WHATSAPP_REGISTRATION_TEMPLATE', 'registration_confirmation'),
        'template_language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'en_US'),
    ],

];
