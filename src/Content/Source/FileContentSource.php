<?php

declare(strict_types=1);

namespace Seteban\Content\Source;

use RuntimeException;

/**
 * Lê `content/dados/unidades.json` e `cursos.json`. É a fonte padrão e também a
 * contingência quando o banco do painel está indisponível e não há cache.
 */
final class FileContentSource implements ContentSourceInterface
{
    /** @var list<array<string, mixed>>|null */
    private ?array $units = null;

    /** @var list<array<string, mixed>>|null */
    private ?array $courses = null;

    public function __construct(
        private readonly string $projectRoot,
    ) {
    }

    public function units(): array
    {
        return $this->units ??= $this->readList('unidades.json', 'unidades', 'unidades');
    }

    public function courses(): array
    {
        return $this->courses ??= $this->readList('cursos.json', 'cursos', 'cursos');
    }

    public function contact(): ?array
    {
        return null;
    }

    public function blog(): array
    {
        return ['categorias' => [], 'posts' => [], 'redirecionamentos' => []];
    }

    public function blogPreview(int $id): ?array
    {
        return null;
    }

    public function isFromPanel(): bool
    {
        return false;
    }

    /** @return list<array<string, mixed>> */
    private function readList(string $file, string $key, string $label): array
    {
        $path = rtrim($this->projectRoot, '/\\')
            . DIRECTORY_SEPARATOR . 'content'
            . DIRECTORY_SEPARATOR . 'dados'
            . DIRECTORY_SEPARATOR . $file;

        if (!is_file($path)) {
            throw new RuntimeException("Arquivo de {$label} não encontrado: {$path}");
        }

        $raw = file_get_contents($path);
        if ($raw === false) {
            throw new RuntimeException("Não foi possível ler o arquivo de {$label}: {$path}");
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || !isset($decoded[$key]) || !is_array($decoded[$key])) {
            throw new RuntimeException("JSON de {$label} inválido em {$path}");
        }

        return array_values($decoded[$key]);
    }
}
