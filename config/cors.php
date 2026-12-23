<?php

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    // L'application et l'administration n'en ont pas besoin. Pour un autre site : CORS_ORIGINS=https://exemple.org
    'allowed_origins' => array_filter(explode(',', env('CORS_ORIGINS', ''))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
