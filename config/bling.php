<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Bling API Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for Bling API integration
    |
    */

    'api' => [
        'base_url' => env('BLING_BASE_URL', 'https://api.bling.com.br/Api/v3'),
        'bearer_token' => env('BLING_BEARER_TOKEN'),
        'timeout' => env('BLING_TIMEOUT', 30),
    ],

    'rate_limit' => [
        // Fixed delay applied before each request, per worker.
        // 2000ms = 0.5 req/s per worker. Bling allows 3 req/s per account,
        // so 4 workers stay at 2 req/s in total (67% of the limit).
        'delay_ms' => (int) env('BLING_RATE_LIMIT_DELAY_MS', 2000),
    ],

    'defaults' => [
        'limit_per_page' => 100,
        'max_pages' => 10,
        'invoice_status' => 5, // Autorizada
        'invoice_type' => 'S', // Saída
    ],

    'logging' => [
        'enabled' => env('BLING_LOGGING_ENABLED', true),
        'log_requests' => env('BLING_LOG_REQUESTS', false),
        'log_responses' => env('BLING_LOG_RESPONSES', false),
    ],

];