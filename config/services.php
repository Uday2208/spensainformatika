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

    'cloudinary' => [
        // Object storage gambar (paket gratis). Secret hanya di env
        // server/Vercel; kosong = fallback data URI lama tetap jalan.
        'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
        'api_key' => env('CLOUDINARY_API_KEY'),
        'api_secret' => env('CLOUDINARY_API_SECRET'),
        'folder' => env('CLOUDINARY_FOLDER', 'spensainformatika'),
    ],

    'ai' => [
        'provider' => env('AI_PROVIDER', 'gemini'),
        'enabled' => filter_var(env('AI_GRADING_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('AI_GRADING_TIMEOUT', 20),
        'max_retries' => (int) env('AI_GRADING_MAX_RETRIES', 1),
        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        ],
        'gemini' => [
            // API key Gemini TIDAK dari environment: satu sumbernya
            // adalah Pengaturan admin (tersimpan terenkripsi di DB).
            'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        ],
    ],

];
