<?php

return [
    'mode' => env('STORE_MODE', 'client'), // 'demo' | 'client'

    // Reverse proxy IPs (comma list or '*'); read here because env() is not loaded yet in bootstrap/app.php.
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    'admin' => [
        'per_page' => 8, // every admin list (owner's rule)
    ],

    'demo' => [
        'ttl_hours' => 24,
        'create_limit_per_ip_per_hour' => 5,
        'template_ref' => 'TEMPLATE',
    ],
];
