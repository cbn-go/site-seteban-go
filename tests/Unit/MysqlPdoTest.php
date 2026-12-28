<?php

declare(strict_types=1);

namespace Tests\Unit;

use PDO;
use PHPUnit\Framework\TestCase;
use Seteban\Database\MysqlPdo;

final class MysqlPdoTest extends TestCase
{
    public function testOptionsOmitSslWhenCaIsEmpty(): void
    {
        $options = MysqlPdo::options('  ');

        self::assertSame(PDO::ERRMODE_EXCEPTION, $options[PDO::ATTR_ERRMODE]);
        if (defined('PDO::MYSQL_ATTR_SSL_CA')) {
            self::assertArrayNotHasKey(PDO::MYSQL_ATTR_SSL_CA, $options);
        }
    }

    public function testOptionsEnableSslCaWhenConfigured(): void
    {
        if (!defined('PDO::MYSQL_ATTR_SSL_CA')) {
            self::markTestSkipped('pdo_mysql não está carregado neste PHP.');
        }

        $options = MysqlPdo::options('/etc/pki/tls/certs/ca-bundle.crt', [
            PDO::ATTR_TIMEOUT => 2,
        ]);

        self::assertSame('/etc/pki/tls/certs/ca-bundle.crt', $options[PDO::MYSQL_ATTR_SSL_CA]);
        self::assertSame(2, $options[PDO::ATTR_TIMEOUT]);
    }
}
