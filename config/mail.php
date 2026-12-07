<?php

declare(strict_types=1);

$env = static function (string $key, ?string $default = null): ?string {
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($value === false || $value === null || $value === '') {
        return $default;
    }

    return (string) $value;
};

return [
    'mailer' => $env('MAIL_MAILER', 'smtp'),
    'host' => $env('MAIL_HOST', 'smtp.hostinger.com'),
    'port' => (int) $env('MAIL_PORT', '465'),
    'encryption' => $env('MAIL_ENCRYPTION', 'ssl'),
    'username' => $env('MAIL_USERNAME', ''),
    'password' => $env('MAIL_PASSWORD', ''),
    'from' => [
        'address' => $env('MAIL_FROM_ADDRESS', 'secretaria@setebango.com.br'),
        'name' => $env('MAIL_FROM_NAME', 'SETEBAN-GO'),
    ],
    'secretaria_address' => $env('MAIL_TO_SECRETARIA', 'secretaria@setebango.com.br'),
];
