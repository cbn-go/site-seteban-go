<?php

declare(strict_types=1);

namespace Tests\Unit\Content;

use DateTimeImmutable;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;
use Seteban\Content\Source\CachedDatabaseContentSource;
use Seteban\Content\Source\ContentSourceLogger;
use Seteban\Content\Source\DatabaseContentReader;
use Seteban\Content\Source\FileContentSource;
use Tests\Support\PanelContentDatabase;

final class CachedDatabaseContentSourceTest extends TestCase
{
    private string $dir;
    private string $cacheFile;
    private string $logFile;
    private int $connections = 0;
    private int $now = 1_000_000;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'seteban-content-' . bin2hex(random_bytes(4));
        $this->cacheFile = $this->dir . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'snapshot.json';
        $this->logFile = $this->dir . DIRECTORY_SEPARATOR . 'content.log';
    }

    protected function tearDown(): void
    {
        foreach ([$this->cacheFile, $this->logFile] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        foreach ([dirname($this->cacheFile), $this->dir] as $dir) {
            if (is_dir($dir)) {
                @rmdir($dir);
            }
        }
    }

    public function testReadsDatabaseAndWritesCache(): void
    {
        $pdo = PanelContentDatabase::create();
        $source = $this->source(fn (): PDO => $pdo);

        self::assertSame(['sede', 'anapolis'], array_column($source->units(), 'slug'));
        self::assertSame('contato@painel.org', $source->contact()['email_contato']);
        self::assertTrue($source->isFromPanel());
        self::assertFileExists($this->cacheFile);
        self::assertSame(1, $this->connections);
    }

    public function testFreshCacheIsUsedWithoutTouchingTheDatabase(): void
    {
        $pdo = PanelContentDatabase::create();
        $this->source(fn (): PDO => $pdo)->units();

        $this->now += 299;
        $this->connections = 0;
        $source = $this->source(fn (): PDO => throw new PDOException('não deveria conectar'));

        self::assertSame(['sede', 'anapolis'], array_column($source->units(), 'slug'));
        self::assertSame(0, $this->connections);
        self::assertFileDoesNotExist($this->logFile);
    }

    public function testExpiredCacheWithSameVersionOnlyChecksVersion(): void
    {
        $pdo = PanelContentDatabase::create();
        $this->source(fn (): PDO => $pdo)->units();

        // Mudança sem incrementar a versão não deve ser relida.
        $pdo->exec("UPDATE seteban_unidades SET nome = 'Nome novo' WHERE slug = 'sede'");
        $this->now += 301;
        $source = $this->source(fn (): PDO => $pdo);

        self::assertSame('Sede — Goiânia', $source->units()[0]['nome']);

        // Versão nova → relê tudo.
        $pdo->exec('UPDATE seteban_conteudo_versao SET versao = 8');
        $this->now += 301;
        $source = $this->source(fn (): PDO => $pdo);
        self::assertSame('Nome novo', $source->units()[0]['nome']);
    }

    public function testDatabaseDownUsesStaleCacheAndLogs(): void
    {
        $pdo = PanelContentDatabase::create();
        $this->source(fn (): PDO => $pdo)->units();

        $this->now += 3600;
        $source = $this->source(fn (): PDO => throw new PDOException("SQLSTATE[HY000] [1045] Access denied for user 'leitura'@'localhost'"));

        self::assertSame(['sede', 'anapolis'], array_column($source->units(), 'slug'));
        self::assertTrue($source->isFromPanel());
        $log = (string) file_get_contents($this->logFile);
        self::assertStringContainsString('content_db_unavailable', $log);
        self::assertStringContainsString('último cache', $log);
        self::assertStringNotContainsString("'leitura'@'localhost'", $log);
    }

    public function testDatabaseDownWithoutCacheFallsBackToRepositoryJson(): void
    {
        $source = $this->source(fn (): PDO => throw new PDOException('Connection refused'));

        self::assertCount(5, $source->units(), 'Os 5 registros de content/dados/unidades.json');
        self::assertSame('bacharel-livre-em-teologia', $source->courses()[0]['slug']);
        self::assertNull($source->contact());
        self::assertFalse($source->isFromPanel());
        self::assertStringContainsString('JSON do repositório', (string) file_get_contents($this->logFile));
    }

    public function testEmptyPanelIsTreatedAsFailure(): void
    {
        $pdo = PanelContentDatabase::create();
        $pdo->exec('UPDATE seteban_unidades SET ativa = 0');
        $source = $this->source(fn (): PDO => $pdo);

        self::assertCount(5, $source->units());
        self::assertFileDoesNotExist($this->cacheFile);
    }

    public function testBlogComesFromCacheAndPreviewReadsDatabaseDirectly(): void
    {
        $pdo = PanelContentDatabase::create();
        $this->source(fn (): PDO => $pdo)->units();

        $this->connections = 0;
        $source = $this->source(fn (): PDO => $pdo);
        self::assertContains('aula-inaugural-2027', array_column($source->blog()['posts'], 'slug'));
        self::assertSame(0, $this->connections, 'Blog vem do cache quente');

        self::assertSame('rascunho', $source->blogPreview(4)['status']);
        self::assertSame(1, $this->connections, 'A prévia consulta o banco');
    }

    public function testPreviewWithDatabaseDownReturnsNullAndLogs(): void
    {
        $source = $this->source(fn (): PDO => throw new PDOException('Connection refused'));

        self::assertNull($source->blogPreview(4));
        self::assertStringContainsString('Pré-visualização do blog indisponível', (string) file_get_contents($this->logFile));
    }

    public function testCacheWrittenBeforeTheBlogIsDiscarded(): void
    {
        $pdo = PanelContentDatabase::create();
        $this->source(fn (): PDO => $pdo)->units();

        // Simula o cache da #35, sem a chave "blog", ainda dentro do TTL.
        $cache = json_decode((string) file_get_contents($this->cacheFile), true);
        unset($cache['dados']['blog']);
        file_put_contents($this->cacheFile, json_encode($cache));

        $this->connections = 0;
        $source = $this->source(fn (): PDO => $pdo);
        self::assertNotSame([], $source->blog()['posts']);
        self::assertSame(1, $this->connections);
    }

    /** @param \Closure(): PDO $factory */
    private function source(\Closure $factory): CachedDatabaseContentSource
    {
        return new CachedDatabaseContentSource(
            function () use ($factory): PDO {
                $this->connections++;

                return $factory();
            },
            static fn (PDO $pdo): DatabaseContentReader => new DatabaseContentReader($pdo, 'https://m', new DateTimeImmutable('2026-12-10')),
            $this->cacheFile,
            300,
            new FileContentSource(dirname(__DIR__, 3)),
            new ContentSourceLogger($this->logFile),
            fn (): int => $this->now,
        );
    }
}
