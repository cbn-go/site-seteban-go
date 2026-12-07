<?php

declare(strict_types=1);

namespace Seteban\Content;

use RuntimeException;

final class SeoRepository
{
    /** @var array<string, mixed>|null */
    private ?array $siteConfigCache = null;

    /** @var list<array<string, mixed>>|null */
    private ?array $pagesCache = null;

    /** @var array<string, array<string, mixed>> */
    private array $jsonLdFileCache = [];

    public function __construct(
        private readonly string $projectRoot,
    ) {
    }

    /** @return array<string, mixed> */
    public function siteConfig(): array
    {
        if ($this->siteConfigCache === null) {
            $this->siteConfigCache = $this->readJson($this->seoPath('config.json'));
        }

        return $this->siteConfigCache;
    }

    /** @return array<string, mixed>|null */
    public function pageForRoute(string $route): ?array
    {
        $pages = $this->loadPages();

        foreach ($pages as $page) {
            if (($page['rota'] ?? null) === $route) {
                return $this->hydratePage($page, $route);
            }
        }

        return null;
    }

    /**
     * Retorna os blocos JSON-LD estruturados para a rota, conforme `content/seo/paginas.json`
     * e os arquivos validados em `content/seo/jsonld/`.
     *
     * @return list<array<string, mixed>>
     */
    public function jsonLdForRoute(string $route): array
    {
        $pageEntry = null;
        foreach ($this->loadPages() as $page) {
            if (($page['rota'] ?? null) === $route) {
                $pageEntry = $page;
                break;
            }
        }

        if ($pageEntry === null) {
            return [];
        }

        $types = $pageEntry['jsonld'] ?? [];
        if (!is_array($types)) {
            return [];
        }

        $blocks = [];
        foreach ($types as $type) {
            if ($type === 'WebSite') {
                $block = $this->readJsonLdFile('site.json');
                if ($block !== null) {
                    $blocks[] = $block;
                }
            } elseif ($type === 'EducationalOrganization') {
                $block = $this->readJsonLdFile('organizacao.json');
                if ($block !== null) {
                    $blocks[] = $block;
                }
            } elseif ($type === 'BreadcrumbList') {
                $trails = $this->readJsonLdFile('trilhas.json');
                if (is_array($trails) && isset($trails[$route]) && is_array($trails[$route])) {
                    $blocks[] = $trails[$route];
                }
            } elseif ($type === 'Course') {
                $slug = basename($route);
                $block = $this->readJsonLdFile("curso-{$slug}.json");
                if ($block !== null) {
                    $blocks[] = $block;
                }
            }
        }

        return $blocks;
    }

    /** @return list<string> */
    public function encodedJsonLdForRoute(string $route): array
    {
        $encoded = [];
        foreach ($this->jsonLdForRoute($route) as $block) {
            $json = json_encode(
                $block,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG
            );
            if (is_string($json)) {
                $encoded[] = $json;
            }
        }

        return $encoded;
    }

    /** @return array<string, mixed> */
    public function pageForNewsSlug(string $slug): array
    {
        $site = $this->siteConfig();
        $siteName = (string) ($site['site_name'] ?? 'SETEBAN-GO');
        $readableTitle = ucfirst(str_replace('-', ' ', $slug));
        $pattern = (string) ($site['padrao_title'] ?? '{titulo} | SETEBAN-GO');
        $fullTitle = str_replace('{titulo}', $readableTitle, $pattern);
        $baseUrl = rtrim((string) ($site['base_url'] ?? ''), '/');
        $img = $site['imagem_compartilhamento'] ?? [];

        return [
            'rota' => '/noticias/' . $slug,
            'nome' => $readableTitle,
            'title' => $readableTitle,
            'full_title' => $fullTitle,
            'description' => "Notícia publicada pelo {$siteName}: {$readableTitle}.",
            'canonical' => $baseUrl . '/noticias/' . $slug,
            'og_type' => 'article',
            'og_image' => $baseUrl . (string) ($img['url'] ?? '/brand/share/seteban-go-share.png'),
            'og_image_alt' => (string) ($img['alt'] ?? $siteName),
            'og_image_width' => (int) ($img['largura'] ?? 1200),
            'og_image_height' => (int) ($img['altura'] ?? 630),
            'site_name' => $siteName,
            'locale' => (string) ($site['locale'] ?? 'pt_BR'),
            'twitter_card' => (string) ($site['twitter_card'] ?? 'summary_large_image'),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function loadPages(): array
    {
        if ($this->pagesCache === null) {
            $data = $this->readJson($this->seoPath('paginas.json'));
            $pages = $data['paginas'] ?? [];
            $this->pagesCache = is_array($pages) ? array_values($pages) : [];
        }

        return $this->pagesCache;
    }

    /**
     * @param array<string, mixed> $page
     * @return array<string, mixed>
     */
    private function hydratePage(array $page, string $route): array
    {
        $site = $this->siteConfig();
        $siteName = (string) ($site['site_name'] ?? 'SETEBAN-GO');
        $baseUrl = rtrim((string) ($site['base_url'] ?? ''), '/');
        $img = $site['imagem_compartilhamento'] ?? [];

        $title = (string) ($page['title'] ?? $page['nome'] ?? $siteName);
        $description = (string) ($page['description'] ?? '');

        if (!empty($page['texto']) && is_string($page['texto'])) {
            $frontMatter = $this->readMarkdownFrontMatter($this->projectRoot . DIRECTORY_SEPARATOR . $page['texto']);
            if (isset($frontMatter['title']) && $frontMatter['title'] !== '') {
                $title = $frontMatter['title'];
            }
            if (isset($frontMatter['meta_description']) && $frontMatter['meta_description'] !== '') {
                $description = $frontMatter['meta_description'];
            }
        }

        $pattern = (string) ($site['padrao_title'] ?? '{titulo} | SETEBAN-GO');
        $fullTitle = $route === '/'
            ? "{$title} | {$siteName}"
            : str_replace('{titulo}', $title, $pattern);

        return [
            'rota' => $route,
            'nome' => (string) ($page['nome'] ?? $title),
            'title' => $title,
            'full_title' => $fullTitle,
            'description' => $description,
            'canonical' => $baseUrl . ($route === '/' ? '/' : $route),
            'og_type' => (string) ($page['og_type'] ?? 'website'),
            'og_image' => $baseUrl . (string) ($img['url'] ?? '/brand/share/seteban-go-share.png'),
            'og_image_alt' => (string) ($img['alt'] ?? $siteName),
            'og_image_width' => (int) ($img['largura'] ?? 1200),
            'og_image_height' => (int) ($img['altura'] ?? 630),
            'site_name' => $siteName,
            'locale' => (string) ($site['locale'] ?? 'pt_BR'),
            'twitter_card' => (string) ($site['twitter_card'] ?? 'summary_large_image'),
        ];
    }

    /** @return array<string, string> */
    private function readMarkdownFrontMatter(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }

        $raw = file_get_contents($path);
        if ($raw === false || !preg_match('/\A---\R(.*?)\R---/s', $raw, $match)) {
            return [];
        }

        $result = [];
        foreach (preg_split('/\R/', $match[1]) ?: [] as $line) {
            if (preg_match('/^([a-zA-Z0-9_]+):\s*(.*)$/', trim($line), $kv)) {
                $result[$kv[1]] = trim($kv[2], " \t\"'");
            }
        }

        return $result;
    }

    private function seoPath(string $filename): string
    {
        return rtrim($this->projectRoot, '/\\')
            . DIRECTORY_SEPARATOR . 'content'
            . DIRECTORY_SEPARATOR . 'seo'
            . DIRECTORY_SEPARATOR . $filename;
    }

    /** @return array<string, mixed>|null */
    private function readJsonLdFile(string $filename): ?array
    {
        if (array_key_exists($filename, $this->jsonLdFileCache)) {
            return $this->jsonLdFileCache[$filename];
        }

        $path = $this->seoPath('jsonld' . DIRECTORY_SEPARATOR . $filename);
        if (!is_file($path)) {
            return null;
        }

        $data = $this->readJson($path);
        $this->jsonLdFileCache[$filename] = $data;

        return $data;
    }

    /** @return array<string, mixed> */
    private function readJson(string $path): array
    {
        if (!is_file($path)) {
            throw new RuntimeException("Arquivo SEO não encontrado: {$path}");
        }

        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException("Não foi possível ler o arquivo SEO: {$path}");
        }

        $decoded = json_decode($content, true);
        if (!is_array($decoded)) {
            throw new RuntimeException("JSON inválido em {$path}");
        }

        return $decoded;
    }
}
