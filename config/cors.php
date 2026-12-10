<?php

/*
| Cross-origin requests. The JSON API is meant for server-to-server integrations with
| bearer tokens, so browsers on other sites are not allowed to call it unless their
| origin is listed in CORS_ALLOWED_ORIGINS (comma separated, exact origins).
*/

return [

    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'],

    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type', 'X-Requested-With'],

    'exposed_headers' => [],

    'max_age' => 3600,

    'supports_credentials' => false,

];
