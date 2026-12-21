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

    'sever_socket' => [
        'url' => env('SERVER_SOCKET_URL'),
        'basic_user' => env('SERVER_SOCKET_BASIC_USER'),
        'basic_pass' => env('SERVER_SOCKET_BASIC_PASS'),
    ],

    // Push service
    'push' => [
        'url' => env('PUSH_SERVICE_URL'),
        'app_id' => env('PUSH_SERVICE_APP_ID'),
        'api_key' => env('PUSH_SERVICE_API_KEY'),
    ],

    'cms' => [
        'base_url' => env('CMS_BASE_URL'),
        'client_key' => env('CMS_CLIENT_KEY'),
        'secret_key' => env('CMS_SECRET_KEY'),
        'token' => env('CMS_TOKEN'),
    ],

    'mirth' => [
        'push_worklist_url' => env('MIRTH_PUSH_WORKLIST_URL', 'http://localhost:6662'),
    ],


];
