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

    // (+) Búsqueda semántica con un modelo local de Ollama (127.0.0.1, nada sale del servidor).
    'ollama' => [
        'enabled' => (bool) env('OLLAMA_ENABLED', false),
        'url' => env('OLLAMA_URL', 'http://127.0.0.1:11434'),
        'model' => env('OLLAMA_EMBED_MODEL', 'bge-m3'),
        'min_similarity' => (float) env('OLLAMA_MIN_SIMILARITY', 0.55),
        'keep_alive' => env('OLLAMA_KEEP_ALIVE', '30m'),
        'query_timeout' => (float) env('OLLAMA_QUERY_TIMEOUT', 4),
        'index_timeout' => (float) env('OLLAMA_INDEX_TIMEOUT', 120),
    ],

    // (+) CU19 Avisos push (Web Push). Claves generadas con `php artisan tutorias:vapid`.
    'webpush' => [
        'public_key' => env('VAPID_PUBLIC_KEY', ''),
        'private_key' => env('VAPID_PRIVATE_KEY', ''),
        // mailto: o URL de contacto que exigen los servicios push.
        'subject' => env('VAPID_SUBJECT'),
    ],

];
