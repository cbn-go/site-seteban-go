<?php

declare(strict_types=1);

namespace Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Seteban\Config\Config;

final class ConfigTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'seteban-config-test-' . bin2hex(random_bytes(4));
        mkdir($this->tempDir, 0755, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            foreach (glob($this->tempDir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            rmdir($this->tempDir);
        }
    }

    public function testGetSupportsDotNotationAndDefaults(): void
    {
        $config = new Config([
            'app' => [
                'name' => 'SETEBAN-GO',
                'debug' => false,
                'nested' => ['flag' => null],
            ],
            'mail' => [
                'host' => 'smtp.hostinger.com',
                'port' => 465,
            ],
        ]);

        self::assertSame('SETEBAN-GO', $config->get('app.name'));
        self::assertFalse($config->get('app.debug'));
        self::assertSame(465, $config->get('mail.port'));
        self::assertSame('fallback', $config->get('mail.missing', 'fallback'));
        self::assertNull($config->get('app.nested.flag', 'default-ignored-when-null-or-key-exists'));
        self::assertTrue($config->has('app.name'));
        self::assertTrue($config->has('app.nested.flag'));
        self::assertFalse($config->has('app.inexistente'));
        self::assertArrayHasKey('mail', $config->all());
    }

    public function testFromDirectoryLoadsOnlyPhpArrayFiles(): void
    {
        file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . 'app.php', "<?php return ['name' => 'SETEBAN-GO'];");
        file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . 'mail.php', "<?php return ['host' => 'smtp.hostinger.com'];");
        file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . 'notes.txt', 'ignore me');

        $config = Config::fromDirectory($this->tempDir);

        self::assertSame('SETEBAN-GO', $config->get('app.name'));
        self::assertSame('smtp.hostinger.com', $config->get('mail.host'));
        self::assertFalse($config->has('notes'));
    }

    public function testFromDirectoryThrowsWhenDirectoryDoesNotExist(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Config::fromDirectory($this->tempDir . DIRECTORY_SEPARATOR . 'nao-existe');
    }
}
