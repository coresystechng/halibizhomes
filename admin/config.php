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
        'use_smtp' => true,
        'smtp' => [
            'host' => 'mail.halibizhomes.com',
            'username' => 'no-reply@halibizhomes.com',
            'password' => 'ti7N%sB&(xw0DcqL',
            'port' => 465,
            'secure' => 'tls',
        ],
    ],
    'admin' => [
        'session_name' => 'halibiz_admin',
    ],
];
