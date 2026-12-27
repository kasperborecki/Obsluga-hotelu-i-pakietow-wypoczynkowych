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

    'swagger_docs' => [
        'username' => env('SWAGGER_DOCS_USERNAME'),
        'password_hash' => env('SWAGGER_DOCS_PASSWORD_HASH'),
    ],

    'jwt' => [
        'issuer' => env('JWT_ISSUER'),
        'audience' => env('JWT_AUDIENCE'),
        'algorithm' => env('JWT_ALGORITHM', 'RS256'),
        'public_key_path' => env('JWT_PUBLIC_KEY_PATH'),
        'private_key_path' => env('JWT_PRIVATE_KEY_PATH'),
        'access_token_ttl' => (int) env('JWT_ACCESS_TOKEN_TTL', 900),
    ],

    'hotel_partners' => [
        'A' => [
            'base_url' => env('PARTNER_A_BASE_URL'),
            'token' => env('PARTNER_A_TOKEN'),
        ],
        'B' => [
            'base_url' => env('PARTNER_B_BASE_URL'),
            'token' => env('PARTNER_B_TOKEN'),
        ],
        'D' => [
            'base_url' => env('PARTNER_D_BASE_URL'),
            'token' => env('PARTNER_D_TOKEN'),
        ],
        'timeout' => 5,
    ],

];
