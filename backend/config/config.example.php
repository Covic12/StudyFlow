<?php
// Copy this file to config.php and replace local values. Never commit config.php.
return [
    'database' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'studyflow',
        'username' => 'studyflow_user',
        'password' => 'change_me_locally',
        'charset' => 'utf8mb4',
    ],
    'jwt' => ['secret' => '', 'ttl' => 3600],
    // Add the exact frontend origin here only when frontend and API use different origins.
    'cors' => ['allowed_origins' => []],
    'external_api' => ['open_library_base_url' => 'https://openlibrary.org'],
];
