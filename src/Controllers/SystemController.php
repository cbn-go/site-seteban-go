<?php

declare(strict_types=1);

namespace Seteban\Controllers;

use Seteban\Config\Config;
use Seteban\Content\Blog\BlogRepository;
use Seteban\Content\CourseOffer;
use Seteban\Content\CourseRepository;
use Seteban\Content\SeoRepository;
use Seteban\Http\Request;
use Seteban\Http\Response;

final class SystemController
{
    public function __construct(
        private readonly Config $config,
        private readonly SeoRepository $seo,
        private readonly CourseRepository $courses,
        private readonly BlogRepository $blog,
    ) {
    }

    /**
     * `sitemap.xml` (#36): páginas de `paginas.json`, cursos, categorias do blog e
     * postagens visíveis, estas com `lastmod` da última alteração no painel.
     */
    public function sitemap(Request $request): Response
    {
        $site = $this->seo->siteConfig();
        $baseUrl = rtrim((string) ($site['base_url'] ?? $this->config->get('app.url', 'https://seteban.cbngo.org.br')), '/');

        /** @var array<string, string|null> $entries rota => lastmod */
        $entries = [];
        foreach ($this->seo->indexableRoutes() as $route) {
            $entries[$route] = null;
        }
        foreach ($this->courses->all() as $course) {
            if (!CourseOffer::hasPage($course)) {
                continue;
            }
            $entries['/cursos/' . $course['slug']] ??= null;
        }
        $posts = $this->blog->visible();
        if ($posts !== []) {
            $entries['/blog'] = $posts[0]['atualizado_em'] ?? $posts[0]['publicado_em'] ?? null;
        }
        foreach ($this->blog->categories() as $category) {
            $entries['/blog/categoria/' . $category['slug']] = null;
        }
        foreach ($posts as $post) {
            $entries[$post['url']] = $post['atualizado_em'] ?? $post['publicado_em'] ?? null;
        }

        $esc = static fn (string $value): string => htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];
        foreach ($entries as $route => $lastmod) {
            $lines[] = '  <url>';
            $lines[] = '    <loc>' . $esc($baseUrl . ($route === '/' ? '/' : $route)) . '</loc>';
            if ($lastmod !== null && strtotime($lastmod) !== false) {
                $lines[] = '    <lastmod>' . date(DATE_ATOM, (int) strtotime($lastmod)) . '</lastmod>';
            }
            $lines[] = '  </url>';
        }
        $lines[] = '</urlset>';

        return Response::xml(implode("\n", $lines) . "\n");
    }

    public function health(Request $request): Response
    {
        return Response::json(
            [
                'status' => 'ok',
                'app' => (string) $this->config->get('app.name', 'SETEBAN-GO'),
            ],
            200,
            ['Cache-Control' => 'no-store, no-cache, must-revalidate']
        );
    }

    public function robots(Request $request): Response
    {
        $env = strtolower((string) $this->config->get('app.env', 'production'));
        if ($env === 'staging') {
            return Response::text("User-agent: *\nDisallow: /\n");
        }

        $site = $this->seo->siteConfig();
        $baseUrl = rtrim((string) ($site['base_url'] ?? $this->config->get('app.url', 'https://seteban.cbngo.org.br')), '/');

        $content = implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /matriculas?*',
            'Sitemap: ' . $baseUrl . '/sitemap.xml',
            '',
        ]);

        return Response::text($content);
    }
}
