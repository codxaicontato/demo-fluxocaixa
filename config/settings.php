<?php

declare(strict_types=1);

return [
    'app' => [
        'name' => 'FluxoCaixa',
        'version' => '1.0.0',
        'env' => $_ENV['APP_ENV'] ?? 'development',
        'debug' => true,
        'url' => 'http://localhost:8080',
    ],
    'database' => [
        'path' => __DIR__ . '/../database/database.sqlite',
    ],
    'session' => [
        'name' => 'fluxocaixa_session',
        'lifetime' => 3600,
        'path' => '/',
        'secure' => false,
        'httponly' => true,
    ],
    'twig' => [
        'templates' => __DIR__ . '/../templates',
        'cache' => false,
        'debug' => true,
        'auto_reload' => true,
    ],
    'logger' => [
        'name' => 'fluxocaixa',
        'path' => __DIR__ . '/../logs/app.log',
        'level' => 'debug',
    ],
];

