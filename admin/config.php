<?php

declare(strict_types=1);

return [
    'db' => [
        'host' => 'localhost',
        'name' => 'halibizhomes',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'mail' => [
        'to' => 'inquires@halibizhomes.com',
        'from_email' => 'no-reply@halibizhomes.com',
        'from_name' => 'Halibiz Homes',
        'use_smtp' => false,
        'smtp' => [
            'host' => '',
            'username' => '',
            'password' => '',
            'port' => 587,
            'secure' => 'tls',
        ],
    ],
    'admin' => [
        'session_name' => 'halibiz_admin',
    ],
];
