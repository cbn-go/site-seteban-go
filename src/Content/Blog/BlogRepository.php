<?php

declare(strict_types=1);

namespace Seteban\Content\Blog;

use Closure;
use Seteban\Content\ContentFormat;
use Seteban\Content\Source\ContentSourceInterface;

/**
 * Postagens do blog visíveis no site (#36).
 *
 * Regra do painel (`SetebanPost::scopeVisiveisNoSite`):
 * `status = 'publicado' OR (status = 'agendado' AND publicado_em <= agora)`.
 * A regra é aplicada aqui, a cada requisição, para que um agendamento entre no ar
 * na hora certa mesmo com o cache do conteúdo ainda válido.
 */
final class BlogRepository
{
    public const PER_PAGE = 9;

    /** @var list<array<string, mixed>>|null */
    private ?array $visible = null;

    /** @param (Closure(): int)|null $clock */
    public function __construct(
        private readonly ContentSourceInterface $source,
        private readonly ?Closure $clock = null,
    ) {
    }

    /** @return list<array<string, mixed>> Mais recentes primeiro. */
    public function visible(): array
    {
        if ($this->visible !== null) {
            return $this->visible;
        }

        $now = $this->now();
        $posts = array_values(array_filter(
            $this->source->blog()['posts'],
            static fn (array $post): bool => self::isVisible($post, $now)
        ));

        usort($posts, static fn (array $a, array $b): int => [self::time($b), $b['id'] ?? 0] <=> [self::time($a), $a['id'] ?? 0]);

        return $this->visible = array_map([self::class, 'withDisplayFields'], $posts);
    }

    /** @param array<string, mixed> $post */
    public static function isVisible(array $post, int $now): bool
    {
        $status = $post['status'] ?? '';
        if ($status === 'publicado') {
            return true;
        }

        return $status === 'agendado' && self::time($post) !== null && self::time($post) <= $now;
    }

    /**
     * @return array{items: list<array<string, mixed>>, page: int, pages: int, total: int}|null
     *         `null` quando a página pedida não existe.
     */
    public function paginate(int $page, ?string $categorySlug = null, int $perPage = self::PER_PAGE): ?array
    {
        $posts = $categorySlug === null
            ? $this->visible()
            : array_values(array_filter($this->visible(), static fn (array $p): bool => ($p['categoria']['slug'] ?? null) === $categorySlug));

        $total = count($posts);
        $pages = max(1, (int) ceil($total / $perPage));
        if ($page < 1 || $page > $pages) {
            return null;
        }

        return [
            'items' => array_slice($posts, ($page - 1) * $perPage, $perPage),
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ];
    }

    /**
     * @return array{post: array<string, mixed>}|array{redirect: string}|null
     */
    public function find(string $slug): ?array
    {
        foreach ($this->visible() as $post) {
            if ($post['slug'] === $slug) {
                return ['post' => $post];
            }
        }

        $target = $this->source->blog()['redirecionamentos'][$slug] ?? null;
        if (is_string($target) && $target !== $slug) {
            foreach ($this->visible() as $post) {
                if ($post['slug'] === $target) {
                    return ['redirect' => $target];
                }
            }
        }

        return null;
    }

    /** Postagem em qualquer status para a prévia assinada, com os campos de exibição. */
    public function preview(int $id): ?array
    {
        $post = $this->source->blogPreview($id);

        return $post !== null ? self::withDisplayFields($post) : null;
    }

    /**
     * "Leia também": da mesma categoria; se faltar, completa com as mais recentes.
     *
     * @param array<string, mixed> $post
     * @return list<array<string, mixed>>
     */
    public function related(array $post, int $limit = 3): array
    {
        $others = array_values(array_filter($this->visible(), static fn (array $p): bool => $p['id'] !== $post['id']));
        $category = $post['categoria']['slug'] ?? null;

        $same = $category === null ? [] : array_values(array_filter($others, static fn (array $p): bool => ($p['categoria']['slug'] ?? null) === $category));

        return self::fill($same, $others, $limit);
    }

    /**
     * Bloco "Do blog" da Home: destaques primeiro, completando com as mais recentes.
     *
     * @return list<array<string, mixed>>
     */
    public function forHome(int $limit = 3): array
    {
        $featured = array_values(array_filter($this->visible(), static fn (array $p): bool => !empty($p['destaque'])));

        return self::fill($featured, $this->visible(), $limit);
    }

    /** @return list<array<string, mixed>> */
    public function latest(int $limit): array
    {
        return array_slice($this->visible(), 0, $limit);
    }

    /**
     * Categorias que têm ao menos uma postagem visível, na ordem do painel.
     *
     * @return list<array{slug: string, nome: string, total: int}>
     */
    public function categories(): array
    {
        $counts = [];
        foreach ($this->visible() as $post) {
            $slug = $post['categoria']['slug'] ?? null;
            if ($slug !== null) {
                $counts[$slug] = ($counts[$slug] ?? 0) + 1;
            }
        }

        $result = [];
        foreach ($this->source->blog()['categorias'] as $category) {
            if (isset($counts[$category['slug']])) {
                $result[] = $category + ['total' => $counts[$category['slug']]];
            }
        }

        return $result;
    }

    /** @return array{slug: string, nome: string, total: int}|null */
    public function category(string $slug): ?array
    {
        foreach ($this->categories() as $category) {
            if ($category['slug'] === $slug) {
                return $category;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $post
     * @return array<string, mixed>
     */
    private static function withDisplayFields(array $post): array
    {
        $summary = $post['resumo'] ?? null;
        $post['resumo_exibicao'] = is_string($summary) && $summary !== ''
            ? $summary
            : ContentFormat::excerpt((string) ($post['corpo'] ?? ''), 160);
        $post['data_exibicao'] = ContentFormat::longDate($post['publicado_em'] ?? null);
        $post['url'] = '/blog/' . $post['slug'];

        return $post;
    }

    /**
     * @param list<array<string, mixed>> $first
     * @param list<array<string, mixed>> $rest
     * @return list<array<string, mixed>>
     */
    private static function fill(array $first, array $rest, int $limit): array
    {
        $result = [];
        foreach ([...$first, ...$rest] as $post) {
            if (count($result) >= $limit) {
                break;
            }
            $result[$post['id']] ??= $post;
        }

        return array_values($result);
    }

    /** @param array<string, mixed> $post */
    private static function time(array $post): ?int
    {
        $value = $post['publicado_em'] ?? null;
        $time = is_string($value) && $value !== '' ? strtotime($value) : false;

        return $time === false ? null : $time;
    }

    private function now(): int
    {
        return $this->clock !== null ? ($this->clock)() : time();
    }
}
