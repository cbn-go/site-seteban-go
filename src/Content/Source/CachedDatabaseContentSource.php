<?php

declare(strict_types=1);

namespace Seteban\Content\Source;

use Closure;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Conteúdo do painel com cache em arquivo e contingência em cascata (#35):
 *
 *  1. cache dentro do TTL → usa sem tocar no banco;
 *  2. cache vencido → consulta só a versão; mesma versão renova o cache, versão nova relê tudo;
 *  3. falha no banco → último cache (mesmo vencido) → JSON do repositório.
 */
final class CachedDatabaseContentSource implements ContentSourceInterface
{
    /** @var array{versao: int, unidades: list<array<string, mixed>>, cursos: list<array<string, mixed>>, contato: array<string, mixed>|null, blog: array<string, mixed>}|null */
    private ?array $snapshot = null;

    private bool $resolved = false;

    /**
     * @param Closure(): PDO $pdoFactory
     * @param Closure(PDO): DatabaseContentReader $readerFactory
     */
    public function __construct(
        private readonly Closure $pdoFactory,
        private readonly Closure $readerFactory,
        private readonly string $cacheFile,
        private readonly int $ttlSeconds,
        private readonly ContentSourceInterface $fallback,
        private readonly ContentSourceLogger $logger,
        private readonly ?Closure $clock = null,
    ) {
    }

    public function units(): array
    {
        return $this->snapshot()['unidades'] ?? $this->fallback->units();
    }

    public function courses(): array
    {
        return $this->snapshot()['cursos'] ?? $this->fallback->courses();
    }

    public function contact(): ?array
    {
        $snapshot = $this->snapshot();

        return $snapshot !== null ? $snapshot['contato'] : $this->fallback->contact();
    }

    public function blog(): array
    {
        return $this->snapshot()['blog'] ?? $this->fallback->blog();
    }

    public function blogPreview(int $id): ?array
    {
        try {
            return ($this->readerFactory)(($this->pdoFactory)())->previewPost($id);
        } catch (Throwable $e) {
            $this->logger->warning('content_db_unavailable', 'Pré-visualização do blog indisponível.', $e);

            return null;
        }
    }

    public function isFromPanel(): bool
    {
        return $this->snapshot() !== null;
    }

    /** @return array{versao: int, unidades: list<array<string, mixed>>, cursos: list<array<string, mixed>>, contato: array<string, mixed>|null, blog: array<string, mixed>}|null */
    private function snapshot(): ?array
    {
        if ($this->resolved) {
            return $this->snapshot;
        }
        $this->resolved = true;

        $cached = $this->readCache();
        $now = $this->now();

        if ($cached !== null && ($now - $cached['gerado_em']) < $this->ttlSeconds) {
            return $this->snapshot = $cached['dados'];
        }

        try {
            $reader = ($this->readerFactory)(($this->pdoFactory)());

            if ($cached !== null && $reader->version() === $cached['dados']['versao']) {
                $this->writeCache($cached['dados'], $now);

                return $this->snapshot = $cached['dados'];
            }

            $fresh = $reader->snapshot();
            if ($fresh['unidades'] === []) {
                throw new RuntimeException('O painel não retornou nenhuma unidade ativa.');
            }
            $this->writeCache($fresh, $now);

            return $this->snapshot = $fresh;
        } catch (Throwable $e) {
            if ($cached !== null) {
                $this->logger->warning('content_db_unavailable', 'Usando o último cache do painel (versão ' . $cached['dados']['versao'] . ').', $e);

                return $this->snapshot = $cached['dados'];
            }

            $this->logger->warning('content_db_unavailable', 'Sem cache do painel; usando os JSON do repositório.', $e);

            return $this->snapshot = null;
        }
    }

    /** @return array{gerado_em: int, dados: array{versao: int, unidades: list<array<string, mixed>>, cursos: list<array<string, mixed>>, contato: array<string, mixed>|null, blog: array<string, mixed>}}|null */
    private function readCache(): ?array
    {
        if (!is_file($this->cacheFile)) {
            return null;
        }
        $raw = @file_get_contents($this->cacheFile);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (
            !is_array($decoded)
            || !isset($decoded['gerado_em'], $decoded['dados']['versao'])
            || !is_array($decoded['dados']['unidades'] ?? null)
            || !is_array($decoded['dados']['cursos'] ?? null)
            // Cache gravado antes do blog (#36): descarta para não ficar sem postagens.
            || !is_array($decoded['dados']['blog']['posts'] ?? null)
        ) {
            return null;
        }

        return $decoded;
    }

    /** @param array{versao: int, unidades: list<array<string, mixed>>, cursos: list<array<string, mixed>>, contato: array<string, mixed>|null, blog: array<string, mixed>} $data */
    private function writeCache(array $data, int $now): void
    {
        $dir = dirname($this->cacheFile);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return;
        }

        $json = json_encode(['gerado_em' => $now, 'dados' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return;
        }

        $tmp = $this->cacheFile . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, $json, LOCK_EX) === false) {
            return;
        }
        if (!@rename($tmp, $this->cacheFile)) {
            @unlink($tmp);
        }
    }

    private function now(): int
    {
        return $this->clock !== null ? (int) ($this->clock)() : time();
    }
}
