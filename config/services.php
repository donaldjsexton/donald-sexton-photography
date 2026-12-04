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

    'analytics' => [
        'enabled' => env('FIRST_PARTY_ANALYTICS', true),
    ],

    'clarity' => [
        'id' => env('CLARITY_ID'),
    ],

    'google_analytics' => [
        'measurement_id' => env('GOOGLE_ANALYTICS_MEASUREMENT_ID'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/admin/settings/google/callback'),
        'places_api_key' => env('GOOGLE_PLACES_API_KEY'),
    ],

    'webpush' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', 'mailto:hello@donaldsextonphotography.com'),
    ],

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-haiku-4-5-20251001'),
        'version' => '2023-06-01',
        // When true, saving published content with missing SEO metadata
        // queues a job that backfills the title/description automatically.
        'auto_seo' => env('ANTHROPIC_AUTO_SEO', false),
    ],

    'whcc' => [
        // Bearer API key (stage key for test, live key later). Env only, never committed.
        'key' => env('WHCC_API_KEY'),
        'base_url' => env('WHCC_BASE_URL', 'https://apis-stage.whcc.com/api'),
        'version' => env('WHCC_API_VERSION', '2026-10'),
    ],

];
