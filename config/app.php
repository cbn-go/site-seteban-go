<?php

declare(strict_types=1);

$env = static function (string $key, ?string $default = null): ?string {
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($value === false || $value === null || $value === '') {
        return $default;
    }

    return (string) $value;
};

$debugRaw = strtolower((string) $env('APP_DEBUG', 'false'));
$debug = in_array($debugRaw, ['1', 'true', 'yes', 'on'], true);

$admissionsRaw = strtolower((string) $env('ADMISSIONS_OPEN', 'true'));
$admissionsOpen = in_array($admissionsRaw, ['1', 'true', 'yes', 'on'], true);

return [
    'name' => $env('APP_NAME', 'SETEBAN-GO'),
    'env' => $env('APP_ENV', 'production'),
    'debug' => $debug,
    'url' => rtrim((string) $env('APP_URL', 'https://seteban.cbngo.org.br'), '/'),
    'timezone' => $env('APP_TIMEZONE', 'America/Sao_Paulo'),
    'locale' => 'pt_BR',
    'portal_url' => $env('PORTAL_URL', 'https://setebango.edumax.net.br/adm/'),
    'admissions_open' => $admissionsOpen,
    'admissions_label' => $env('ADMISSIONS_LABEL', 'Inscrições abertas'),
    'admissions_term' => $env('ADMISSIONS_TERM', '2027.1'),
];
