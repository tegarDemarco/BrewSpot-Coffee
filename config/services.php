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

    'openrouter' => [
        'api_key' => env('OPENROUTER_API_KEY'),
        'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
        'default_model' => env('OPENROUTER_DEFAULT_MODEL', 'openrouter/free'),
        'ca_bundle' => env('OPENROUTER_CA_BUNDLE'),
        'models' => [
            'openrouter/free' => [
                'name' => 'Auto (Best Free Model)',
                'badge' => 'Otomatis',
                'description' => 'Memilih model gratis terbaik yang tersedia saat ini',
            ],
            'nvidia/nemotron-3.5-lightning:free' => [
                'name' => 'NVIDIA Nemotron 3.5 Lightning',
                'badge' => 'Kilat',
                'description' => 'Sangat cepat untuk tanya-jawab operasional',
            ],
            'nvidia/nemotron-3-ultra-550b-a55b:free' => [
                'name' => 'NVIDIA Nemotron 3 Ultra 550B',
                'badge' => 'Mendalam',
                'description' => 'Model besar untuk analisis bisnis & rute',
            ],
            'recursive/flint-v1.1:free' => [
                'name' => 'Recursive Flint v1.1',
                'badge' => 'Stabil',
                'description' => 'Responsif dan stabil untuk panduan BrewSpot',
            ],
            'liquid/lfm-3-1.7b:free' => [
                'name' => 'LiquidAI LFM3 1.7B',
                'badge' => 'Ringan',
                'description' => 'Model ringan dan sangat cepat',
            ],
            'google/gemma-4-31b-it:free' => [
                'name' => 'Google Gemma 4 31B',
                'badge' => 'Seimbang',
                'description' => 'Cerdas dan rapi untuk panduan & analisis data',
            ],
            'google/gemma-4-26b-a4b-it:free' => [
                'name' => 'Google Gemma 4 26B A4B',
                'badge' => 'Cepat',
                'description' => 'Responsif dengan penalaran efisien',
            ],
            'z-ai/glm-5.3:free' => [
                'name' => 'Z.ai GLM 5.3',
                'badge' => 'Analitik',
                'description' => 'Baik untuk ringkasan dan instruksi terstruktur',
            ],
        ],
    ],

];
