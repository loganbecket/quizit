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

    'feature_requests' => [
        'to' => env('FEATURE_REQUESTS_TO', 'logan@loganbecket.com'),
    ],

    'answer_grader' => [
        'enabled' => (bool) env('ANSWER_GRADER_ENABLED', true),
        'model' => env('ANSWER_GRADER_MODEL', 'qwen3:4b-instruct-2507-q4_K_M'),
        // Other apps on this server share the model in Ollama. Ollama reloads the model when a
        // request asks for a different context size, and each request resets how long the model
        // stays loaded, so these match the hotfire app: 6144 tokens, and -1 to never unload it.
        'context_tokens' => (int) env('ANSWER_GRADER_CONTEXT', 6144),
        'keep_alive' => is_numeric($keepAlive = env('ANSWER_GRADER_KEEP_ALIVE', -1)) ? (int) $keepAlive : $keepAlive,
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
