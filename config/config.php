<?php
// Basic configuration file for database and app-wide settings

return [
    'db' => [
        'host' => '127.0.0.1',
        'name' => 'web_app_db',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
    'base_url' => 'http://172.22.128.1/Web_Application_Development/public',
    'session_timeout' => 900,
],
    'mail' => [
        // For PHPMailer SMTP (recommended). Set enabled=false to disable sending during local dev.
        'enabled' => true,
        'from_email' => 'ryanbulacito@gmail.com',
        'from_name' => 'Web App',

        // Gmail SMTP settings
        'smtp_host' => 'smtp.gmail.com',
        'smtp_port' => 587,
        'smtp_username' => 'ryanbulacito@gmail.com',
        'smtp_password' => 'eqrsidvglhipovki',
        'smtp_encryption' => 'tls', // 'tls' or 'ssl'
    ],
];

