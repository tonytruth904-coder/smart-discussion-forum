<?php

return [
    'name' => env('APP_NAME', 'Smart Discussion Forum'),
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => env('APP_URL', 'http://localhost'),
    'timezone' => 'UTC',
    'locale' => 'en',
    'fallback_locale' => 'en',
    'faker_locale' => 'en_US',
    'cipher' => 'AES-256-CBC',
    'key' => env('APP_KEY'),
    'previous_keys' => [],

    'maintenance' => [
        'driver' => 'file',
    ],

    // Business rules referenced throughout Section 5 of the SDD
    'forum' => [
        'warning_threshold' => (int) env('FORUM_WARNING_THRESHOLD', 2),
        'inactivity_days' => (int) env('FORUM_INACTIVITY_DAYS', 14),
        'blacklist_duration_days' => (int) env('FORUM_BLACKLIST_DURATION_DAYS', 7),
    ],

    'intelligence' => [
        'mode' => env('INTELLIGENCE_SERVICE_MODE', 'embedded'),
        'url' => env('INTELLIGENCE_SERVICE_URL'),
    ],

    // Powers Services\AiQuizGenerator - generates quiz questions per topic/category.
    'ai' => [
        'provider' => env('AI_PROVIDER', 'anthropic'),
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-5'),
    ],
];
