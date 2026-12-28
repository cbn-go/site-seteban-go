<?php

declare(strict_types=1);

$env = static function (string $key, ?string $default = null): ?string {
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($value === false || $value === null || $value === '') {
        return $default;
    }

    return (string) $value;
};

$envBool = static function (string $key, bool $default = false) use ($env): bool {
    $value = $env($key);
    if ($value === null) {
        return $default;
    }

    return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
};

return [
    'host' => $env('DB_HOST', '127.0.0.1'),
    'port' => (int) $env('DB_PORT', '3306'),
    'database' => $env('DB_DATABASE', ''),
    'username' => $env('DB_USERNAME', ''),
    'password' => $env('DB_PASSWORD', ''),
    'ssl_ca' => $env('DB_SSL_CA', $env('MYSQL_ATTR_SSL_CA', '')),
    'enrollment_store_enabled' => $envBool('ENROLLMENT_STORE_ENABLED', false),

    // Conteúdo editado no painel da CBN-GO (#35): `files` (JSON do repositório) ou `database`.
    'content_source' => strtolower((string) $env('CONTENT_SOURCE', 'files')),
    'content_cache_ttl' => (int) $env('CONTENT_CACHE_TTL', '300'),
    // Segredo dos links de pré-visualização do blog (#36); igual ao SETEBAN_PREVIEW_SECRET do painel.
    'blog_preview_secret' => (string) $env('SETEBAN_PREVIEW_SECRET', ''),
    'content_media_url' => rtrim((string) $env('CONTENT_MEDIA_URL', 'https://painel.cbngo.org.br/storage/seteban'), '/'),

    // Usuário só SELECT nas tabelas de conteúdo (seteban_site_leitura), separado do usuário das inscrições.
    'read' => [
        'host' => $env('DB_READ_HOST', $env('DB_HOST', '127.0.0.1')),
        'port' => (int) $env('DB_READ_PORT', $env('DB_PORT', '3306')),
        'database' => $env('DB_READ_DATABASE', $env('DB_DATABASE', '')),
        'username' => $env('DB_READ_USERNAME', ''),
        'password' => $env('DB_READ_PASSWORD', ''),
        'ssl_ca' => $env('DB_READ_SSL_CA', $env('DB_SSL_CA', $env('MYSQL_ATTR_SSL_CA', ''))),
    ],
];
