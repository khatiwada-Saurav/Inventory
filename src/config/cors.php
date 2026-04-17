<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS)
    |--------------------------------------------------------------------------
    | Applies to all routes under the api/* prefix (handled by HandleCors).
    | In production, replace '*' with the exact frontend URL.
    */

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        env('FRONTEND_URL', 'http://localhost:3000'),
        'http://localhost:3001',
        'http://localhost:3002',
        'http://localhost:3003',
    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // Cookies / Authorization headers are sent with cross-origin requests
    'supports_credentials' => false,

];
