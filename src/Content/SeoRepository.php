<?php

declare(strict_types=1);

namespace Seteban\Content;

use RuntimeException;
use Seteban\Content\Source\ContentSourceInterface;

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
        private readonly ?ContentSourceInterface $content = null,
    ) {
    }

    /**
     * Configuração do site (`content/seo/config.json`) com o contato cadastrado no
     * painel sobreposto, quando a fonte de conteúdo do banco estiver ativa (#35).
     *
     * @return array<string, mixed>
     */
    public function siteConfig(): array
    {
        if ($this->siteConfigCache === null) {
            $this->siteConfigCache = $this->withPanelContact($this->readJson($this->seoPath('config.json')));
        }

        return $this->siteConfigCache;
    }

    /**
     * @param array<string, mixed> $site
     * @return array<string, mixed>
     */
    private function withPanelContact(array $site): array
    {
        $contact = $this->panelContact();
        if ($contact === null) {
            return $site;
        }

        $current = is_array($site['contato'] ?? null) ? $site['contato'] : [];
        $whatsapp = (string) ($contact['whatsapp_e164'] ?? '');
        if ($whatsapp !== '') {
            $current['whatsapp_e164'] = $whatsapp;
            $current['telefone_exibicao'] = ContentFormat::phoneFromE164($whatsapp);
        }
        foreach ([
            'email_secretaria' => 'email',
            'email_inscricoes' => 'email_inscricoes',
            'email_contato' => 'email_contato',
            'telefone_fixo' => 'telefone_fixo',
            'horario_atendimento' => 'atendimento',
        ] as $from => $to) {
            if (!empty($contact[$from])) {
                $current[$to] = (string) $contact[$from];
            }
        }
        $site['contato'] = $current;

        // `redes` é posicional nas views: [0] Instagram, [1] Facebook.
        $networks = is_array($site['redes'] ?? null) ? array_values($site['redes']) : [];
        if (!empty($contact['instagram_url'])) {
            $networks[0] = (string) $contact['instagram_url'];
        }
        if (!empty($contact['facebook_url'])) {
            $networks[1] = (string) $contact['facebook_url'];
        }
        ksort($networks);
        $site['redes'] = array_values($networks);
        if (!empty($contact['youtube_url'])) {
            $site['redes_youtube'] = (string) $contact['youtube_url'];
        }
        if (!empty($contact['portal_aluno_url'])) {
            $site['portal_url'] = (string) $contact['portal_aluno_url'];
        }

        return $site;
    }

    /** @return array<string, mixed>|null */
    private function panelContact(): ?array
    {
        if ($this->content === null) {
            return null;
        }

        try {
            return $this->content->contact();
        } catch (\Throwable) {
            return null;
        }
    }

    private function contentFromPanel(): bool
    {
        if ($this->content === null) {
            return false;
        }

        try {
            return $this->content->isFromPanel();
        } catch (\Throwable) {
            return false;
        }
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
                    $blocks[] = $this->contentFromPanel() ? $this->overlayOrganization($block) : $block;
                }
            } elseif ($type === 'BreadcrumbList') {
                $trails = $this->readJsonLdFile('trilhas.json');
                if (is_array($trails) && isset($trails[$route]) && is_array($trails[$route])) {
                    $blocks[] = $trails[$route];
                }
            } elseif ($type === 'Course') {
                $slug = basename($route);
                $block = $this->readJsonLdFile("curso-{$slug}.json");
                if ($this->contentFromPanel()) {
                    $block = $this->overlayCourse($block, $slug, $pageEntry);
                }
                if ($block !== null) {
                    $blocks[] = $block;
                }
            }
        }

        return $blocks;
    }

    /**
     * Refaz contato, redes e unidades da organização com os dados do painel.
     *
     * @param array<string, mixed> $block
     * @return array<string, mixed>
     */
    private function overlayOrganization(array $block): array
    {
        $site = $this->siteConfig();
        $baseUrl = rtrim((string) ($site['base_url'] ?? ''), '/');
        $image = $baseUrl . (string) ($site['imagem_compartilhamento']['url'] ?? '/brand/share/seteban-go-share.png');
        $phone = (string) ($site['contato']['whatsapp_e164'] ?? '');
        $email = (string) ($site['contato']['email'] ?? '');

        if ($phone !== '') {
            $block['telephone'] = $phone;
        }
        if ($email !== '') {
            $block['email'] = $email;
        }
        if (isset($block['contactPoint']) && is_array($block['contactPoint'])) {
            if ($phone !== '') {
                $block['contactPoint']['telephone'] = $phone;
            }
            if ($email !== '') {
                $block['contactPoint']['email'] = $email;
            }
        }
        $sameAs = array_values(array_filter(array_merge(
            is_array($site['redes'] ?? null) ? $site['redes'] : [],
            [$site['redes_youtube'] ?? null]
        )));
        if ($sameAs !== []) {
            $block['sameAs'] = $sameAs;
        }

        $units = $this->content?->units() ?? [];
        foreach ($units as $unit) {
            if (($unit['slug'] ?? null) === 'sede') {
                $block['address'] = self::postalAddress($unit);
            }
        }
        $block['department'] = array_values(array_map(static function (array $unit) use ($image): array {
            $department = [
                '@type' => 'EducationalOrganization',
                'name' => 'SETEBAN-GO — ' . (string) ($unit['nome'] ?? ''),
                'image' => $image,
                'address' => self::postalAddress($unit),
            ];
            $phone = self::unitPhoneE164($unit);
            if ($phone !== null) {
                $department['telephone'] = $phone;
            }

            return $department;
        }, array_filter($units, static fn (array $u): bool => ($u['slug'] ?? null) !== 'sede')));

        return $block;
    }

    /**
     * Refaz as turmas (unidades e horários) do curso com os dados do painel. Se o
     * curso for novo e ainda não tiver arquivo gerado, monta um bloco mínimo.
     *
     * @param array<string, mixed>|null $block
     * @param array<string, mixed> $pageEntry
     * @return array<string, mixed>|null
     */
    private function overlayCourse(?array $block, string $slug, array $pageEntry): ?array
    {
        $course = null;
        foreach ($this->content?->courses() ?? [] as $candidate) {
            if (($candidate['slug'] ?? null) === $slug) {
                $course = $candidate;
                break;
            }
        }
        if ($course === null) {
            return $block;
        }

        $site = $this->siteConfig();
        $baseUrl = rtrim((string) ($site['base_url'] ?? ''), '/');
        $language = (string) ($site['idioma'] ?? 'pt-BR');
        $block ??= [
            '@context' => 'https://schema.org',
            '@type' => 'Course',
            '@id' => $baseUrl . '/cursos/' . $slug . '#curso',
            'name' => (string) ($course['nome'] ?? ''),
            'description' => (string) ($pageEntry['description'] ?? $course['objetivo'] ?? ''),
            'url' => $baseUrl . '/cursos/' . $slug,
            'inLanguage' => $language,
            'provider' => [
                '@type' => 'EducationalOrganization',
                '@id' => $baseUrl . '/#organizacao',
                'name' => (string) ($site['nome_completo'] ?? 'SETEBAN-GO'),
            ],
        ];

        $unitsBySlug = [];
        foreach ($this->content?->units() ?? [] as $unit) {
            $unitsBySlug[(string) ($unit['slug'] ?? '')] = $unit;
        }

        $instances = [];
        foreach ($course['unidades'] ?? [] as $unitSlug) {
            $unit = $unitsBySlug[(string) $unitSlug] ?? null;
            if ($unit === null) {
                continue;
            }
            $instance = [
                '@type' => 'CourseInstance',
                'name' => (string) $course['nome'] . ' — ' . (string) $unit['nome'],
                'courseMode' => 'Onsite',
                'inLanguage' => $language,
                'location' => ['@type' => 'Place', 'name' => (string) $unit['nome'], 'address' => self::postalAddress($unit)],
            ];
            if (!empty($unit['aulas']) && is_array($unit['aulas'])) {
                $instance['courseSchedule'] = array_map(static fn (array $slot): array => [
                    '@type' => 'Schedule',
                    'byDay' => array_map(
                        static fn (string $d): string => ContentFormat::SCHEMA_DAYS[$d] ?? $d,
                        array_values($slot['dias'] ?? [])
                    ),
                    'startTime' => (string) ($slot['inicio'] ?? ''),
                    'endTime' => (string) ($slot['fim'] ?? ''),
                    'repeatFrequency' => 'P1W',
                ], $unit['aulas']);
            }
            $instances[] = $instance;
        }
        $block['hasCourseInstance'] = $instances;

        return $block;
    }

    /**
     * @param array<string, mixed> $unit
     * @return array<string, string|null>
     */
    private static function postalAddress(array $unit): array
    {
        $street = (string) ($unit['endereco'] ?? '');
        if (!empty($unit['bairro'])) {
            $street .= ', ' . (string) $unit['bairro'];
        }

        return [
            '@type' => 'PostalAddress',
            'streetAddress' => $street,
            'addressLocality' => (string) ($unit['cidade'] ?? ''),
            'addressRegion' => (string) ($unit['uf'] ?? 'GO'),
            'postalCode' => isset($unit['cep']) ? (string) $unit['cep'] : null,
            'addressCountry' => 'BR',
        ];
    }

    /** @param array<string, mixed> $unit */
    private static function unitPhoneE164(array $unit): ?string
    {
        $contacts = is_array($unit['contatos'] ?? null) ? $unit['contatos'] : [];
        $raw = (string) ($contacts['whatsapp'] ?? $contacts['telefone'] ?? '');
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ($digits === '') {
            return null;
        }

        return str_starts_with($digits, '55') && strlen($digits) >= 12 ? '+' . $digits : '+55' . $digits;
    }

    /** @return list<string> */
    public function encodedJsonLdForRoute(string $route): array
    {
        return $this->encodeJsonLd($this->jsonLdForRoute($route));
    }

    /**
     * Metadados de uma postagem do blog (#36): title e description de SEO do painel
     * ou, na falta deles, título e resumo; capa como imagem de compartilhamento.
     *
     * @param array<string, mixed> $post
     * @return array<string, mixed>
     */
    public function pageForBlogPost(array $post, bool $preview = false): array
    {
        $meta = $this->pageForRoute('/blog/[slug]') ?? $this->pageForRoute('/blog') ?? [];
        $site = $this->siteConfig();
        $baseUrl = rtrim((string) ($site['base_url'] ?? ''), '/');
        $pattern = (string) ($site['padrao_title'] ?? '{titulo} | SETEBAN-GO');

        $title = (string) ($post['seo_titulo'] ?? '') !== '' ? (string) $post['seo_titulo'] : (string) $post['titulo'];
        $description = (string) ($post['seo_descricao'] ?? '') !== ''
            ? (string) $post['seo_descricao']
            : ContentFormat::excerpt((string) ($post['resumo_exibicao'] ?? $post['resumo'] ?? $post['corpo'] ?? ''), 155);

        $meta = array_merge($meta, [
            'rota' => '/blog/' . $post['slug'],
            'nome' => (string) $post['titulo'],
            'title' => $title,
            'full_title' => str_replace('{titulo}', $title, $pattern),
            'description' => $description,
            'canonical' => $baseUrl . '/blog/' . $post['slug'],
            'og_type' => 'article',
            'article_published_time' => $post['publicado_em'] ?? null,
            'article_modified_time' => $post['atualizado_em'] ?? null,
            'article_section' => $post['categoria']['nome'] ?? null,
        ]);

        $cover = $post['capa'] ?? null;
        if (is_array($cover) && ($cover['src'] ?? '') !== '') {
            $meta['og_image'] = (string) $cover['src'];
            $meta['og_image_alt'] = (string) ($cover['alt'] ?? '') !== '' ? (string) $cover['alt'] : (string) $post['titulo'];
            $meta['og_image_width'] = (int) ($cover['largura'] ?? 0) ?: null;
            $meta['og_image_height'] = (int) ($cover['altura'] ?? 0) ?: null;
        }

        if ($preview) {
            $meta['robots'] = 'noindex, nofollow';
        }

        return $meta;
    }

    /**
     * Metadados da lista do blog, de uma categoria e das páginas seguintes.
     *
     * @param array{slug: string, nome: string}|null $category
     * @return array<string, mixed>
     */
    public function pageForBlogList(?array $category, int $page, int $pages): array
    {
        $meta = $this->pageForRoute('/blog') ?? [];
        $site = $this->siteConfig();
        $baseUrl = rtrim((string) ($site['base_url'] ?? ''), '/');
        $siteName = (string) ($site['site_name'] ?? 'SETEBAN-GO');
        $pattern = (string) ($site['padrao_title'] ?? '{titulo} | SETEBAN-GO');

        $route = $category === null ? '/blog' : '/blog/categoria/' . $category['slug'];
        $title = $category === null ? (string) ($meta['title'] ?? 'Blog e agenda') : $category['nome'] . ' | Blog e agenda';
        if ($category !== null) {
            $meta['description'] = "Postagens de {$category['nome']} no blog do {$siteName}: avisos, eventos, artigos e a vida acadêmica do seminário.";
        }
        if ($page > 1) {
            $title .= " — página {$page}";
        }

        $pageUrl = static fn (int $n): string => $baseUrl . $route . ($n > 1 ? '?pagina=' . $n : '');

        return array_merge($meta, [
            'rota' => $route,
            'nome' => $category['nome'] ?? (string) ($meta['nome'] ?? 'Blog'),
            'title' => $title,
            'full_title' => str_replace('{titulo}', $title, $pattern),
            'canonical' => $pageUrl($page),
            'prev_url' => $page > 1 ? $pageUrl($page - 1) : null,
            'next_url' => $page < $pages ? $pageUrl($page + 1) : null,
        ]);
    }

    /**
     * JSON-LD de uma postagem: trilha (Início › Blog › Categoria › Postagem) e BlogPosting.
     *
     * @param array<string, mixed> $post
     * @return list<array<string, mixed>>
     */
    public function blogPostJsonLd(array $post): array
    {
        $site = $this->siteConfig();
        $baseUrl = rtrim((string) ($site['base_url'] ?? ''), '/');
        $meta = $this->pageForBlogPost($post);
        $organization = $this->readJsonLdFile('organizacao.json') ?? [];

        $trail = [['Início', $baseUrl . '/'], ['Blog', $baseUrl . '/blog']];
        if (isset($post['categoria']['slug'])) {
            $trail[] = [(string) $post['categoria']['nome'], $baseUrl . '/blog/categoria/' . $post['categoria']['slug']];
        }
        $trail[] = [(string) $post['titulo'], $meta['canonical']];

        $posting = [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            '@id' => $meta['canonical'] . '#postagem',
            'headline' => mb_substr((string) $post['titulo'], 0, 110),
            'description' => $meta['description'],
            'url' => $meta['canonical'],
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $meta['canonical']],
            'image' => [$meta['og_image']],
            'datePublished' => $post['publicado_em'] ?? null,
            'dateModified' => $post['atualizado_em'] ?? $post['publicado_em'] ?? null,
            'inLanguage' => 'pt-BR',
            'author' => ($post['autor'] ?? null) !== null
                ? ['@type' => 'Person', 'name' => (string) $post['autor']]
                : ['@type' => 'Organization', 'name' => (string) ($organization['name'] ?? $site['site_name'] ?? 'SETEBAN-GO'), 'url' => $baseUrl . '/'],
            'publisher' => array_filter([
                '@type' => 'EducationalOrganization',
                '@id' => $organization['@id'] ?? $baseUrl . '/#organizacao',
                'name' => (string) ($organization['name'] ?? $site['site_name'] ?? 'SETEBAN-GO'),
                'url' => $baseUrl . '/',
                'logo' => isset($organization['logo']) ? ['@type' => 'ImageObject', 'url' => $organization['logo']] : null,
            ]),
            'articleSection' => $post['categoria']['nome'] ?? null,
        ];

        return [self::breadcrumb($trail), array_filter($posting, static fn ($v): bool => $v !== null)];
    }

    /**
     * Trilha da lista do blog ou de uma categoria.
     *
     * @param array{slug: string, nome: string}|null $category
     * @return list<array<string, mixed>>
     */
    public function blogListJsonLd(?array $category): array
    {
        $baseUrl = rtrim((string) ($this->siteConfig()['base_url'] ?? ''), '/');
        $trail = [['Início', $baseUrl . '/'], ['Blog', $baseUrl . '/blog']];
        if ($category !== null) {
            $trail[] = [$category['nome'], $baseUrl . '/blog/categoria/' . $category['slug']];
        }

        return [self::breadcrumb($trail)];
    }

    /**
     * @param list<array<string, mixed>> $blocks
     * @return list<string>
     */
    public function encodeJsonLd(array $blocks): array
    {
        $encoded = [];
        foreach ($blocks as $block) {
            $json = json_encode($block, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
            if (is_string($json)) {
                $encoded[] = $json;
            }
        }

        return $encoded;
    }

    /**
     * Rotas indexáveis de `paginas.json` (sem os modelos com `[slug]`).
     *
     * @return list<string>
     */
    public function indexableRoutes(): array
    {
        $routes = [];
        foreach ($this->loadPages() as $page) {
            $route = (string) ($page['rota'] ?? '');
            if ($route !== '' && empty($page['modelo']) && !str_contains($route, '[')) {
                $routes[] = $route;
            }
        }

        return $routes;
    }

    /**
     * @param list<array{0: string, 1: string}> $trail
     * @return array<string, mixed>
     */
    private static function breadcrumb(array $trail): array
    {
        $items = [];
        foreach ($trail as $i => [$name, $url]) {
            $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => $url];
        }

        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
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
