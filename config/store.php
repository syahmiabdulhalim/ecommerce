<?php

return [
    'mode' => env('STORE_MODE', 'client'), // 'demo' | 'client'

    'demo' => [
        'ttl_hours' => 24,
        'create_limit_per_ip_per_hour' => 5,
        'template_ref' => 'TEMPLATE',
    ],
];
