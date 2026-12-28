<?php

declare(strict_types=1);

namespace Seteban\Database;

use PDO;

/**
 * Conexão PDO MySQL do site. Azure Database for MySQL exige TLS
 * (`require_secure_transport=ON`); o CA entra só quando DB_SSL_CA está definido.
 */
final class MysqlPdo
{
    /**
     * @param array{host: string, port: int, database: string, username: string, password: string, ssl_ca?: string} $connection
     * @param array<int, mixed> $extraOptions
     */
    public static function connect(array $connection, array $extraOptions = []): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $connection['host'],
            $connection['port'],
            $connection['database'],
        );

        return new PDO(
            $dsn,
            $connection['username'],
            $connection['password'],
            self::options((string) ($connection['ssl_ca'] ?? ''), $extraOptions),
        );
    }

    /**
     * @param array<int, mixed> $extraOptions
     * @return array<int, mixed>
     */
    public static function options(string $sslCa, array $extraOptions = []): array
    {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ] + $extraOptions;

        $sslCa = trim($sslCa);
        if ($sslCa !== '' && defined('PDO::MYSQL_ATTR_SSL_CA')) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
        }

        return $options;
    }
}
