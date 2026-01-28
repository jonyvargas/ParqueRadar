<?php

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => explode(',', env('CORS_ALLOWED_ORIGINS', 'http://localhost:9000,http://localhost:5173,http://localhost:3000,http://127.0.0.1:9000,http://127.0.0.1:5173,http://127.0.0.1:3000')),
    
    'allowed_origins_patterns' => [
        '#^http://192\.168\.\d+\.\d+:9000$#',
        '#^http://192\.168\.\d+\.\d+:5173$#',
        '#^http://10\.\d+\.\d+\.\d+:9000$#',
        '#^http://10\.\d+\.\d+\.\d+:5173$#',
    ],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,

];

