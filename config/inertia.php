<?php

return [
    // Only the admin uses Inertia; this lets the testing helpers verify page components exist.
    'pages' => [
        'paths' => [resource_path('js/admin/Pages')],
        'extensions' => ['vue'],
    ],
];
