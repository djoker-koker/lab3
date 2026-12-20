<?php
declare(strict_types=1);

return [
    'db' => [
        'host' => getenv('DB_HOST') ?: 'db',
        'port' => getenv('DB_PORT') ?: '3306',
        'name' => getenv('DB_NAME') ?: 'nexcent_travel',
        'user' => getenv('DB_USER') ?: 'nexcent_user',
        'password' => getenv('DB_PASSWORD') ?: 'nexcent_password_2026',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name' => 'Nexcent Travel',
        'url' => getenv('APP_URL') ?: 'http://localhost:8080',
        'environment' => getenv('APP_ENV') ?: 'production',
    ],
];
