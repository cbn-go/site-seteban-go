<?php

declare(strict_types=1);

namespace Tests\Support;

use Seteban\Content\Source\ContentSourceInterface;

/**
 * Fonte de conteúdo em memória com um snapshot do painel (como o gerado pelo
 * `DatabaseContentReader`), para testar páginas sem MySQL nem cache em disco.
 */
final class SnapshotContentSource implements ContentSourceInterface
{
    /**
     * @param array<string, mixed> $snapshot
     * @param array<int, array<string, mixed>> $previews postagens por id, em qualquer status
     */
    public function __construct(
        private readonly array $snapshot,
        private readonly array $previews = [],
    ) {
    }

    public function units(): array
    {
        return $this->snapshot['unidades'];
    }

    public function courses(): array
    {
        return $this->snapshot['cursos'];
    }

    public function contact(): ?array
    {
        return $this->snapshot['contato'];
    }

    public function blog(): array
    {
        return $this->snapshot['blog'] ?? ['categorias' => [], 'posts' => [], 'redirecionamentos' => []];
    }

    public function blogPreview(int $id): ?array
    {
        return $this->previews[$id] ?? null;
    }

    public function isFromPanel(): bool
    {
        return true;
    }
}
