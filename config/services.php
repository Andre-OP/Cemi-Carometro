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

    /*
    |--------------------------------------------------------------------------
    | InControl Web (controle de acesso da escola)
    |--------------------------------------------------------------------------
    |
    | Usado por "php artisan incontrol:sync". Os valores padrão são os mesmos
    | que antes ficavam fixos no código; em produção defina no .env.
    |
    | limit: quantos eventos são buscados a cada sincronização (a cada 5 min).
    |        Se mais eventos que isso acontecerem nesse intervalo, os
    |        excedentes não são importados — aumente se necessário.
    |
    */

    'incontrol' => [
        'url' => env('INCONTROL_URL', 'https://localhost:4441'),
        'username' => env('INCONTROL_USERNAME', 'admin'),
        'password' => env('INCONTROL_PASSWORD', 'admin'),
        'limit' => (int) env('INCONTROL_LIMIT', 50),
        'verify_ssl' => (bool) env('INCONTROL_VERIFY_SSL', false),
    ],

];
