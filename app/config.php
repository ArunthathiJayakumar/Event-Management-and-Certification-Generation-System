<?php
declare(strict_types=1);

// Update these for your environment
return [
    'db' => [
        'host' => '127.0.0.1',
        'name' => 'event_cert_sys',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'base_url' => '', // e.g. "/Hack1/public" if not using vhost; leave "" if webroot is public/
        'cert_qr_enabled' => true,
        'timezone' => 'Asia/Kolkata',
    ],
];


