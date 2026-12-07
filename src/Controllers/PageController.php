<?php

declare(strict_types=1);

namespace Seteban\Controllers;

use Seteban\Config\Config;
use Seteban\Content\SeoRepository;
use Seteban\Content\UnitRepository;
use Seteban\Http\Request;
use Seteban\Http\Response;
use Seteban\View\Navigation;
use Seteban\View\ViewRendererInterface;

final class PageController
{
    public function __construct(
        private readonly ViewRendererInterface $view,
        private readonly SeoRepository $seo,
        private readonly UnitRepository $units,
        private readonly Config $config,
    ) {
    }

    public function home(Request $request): Response
    {
        $meta = $this->seo->pageForRoute('/') ?? $this->fallbackMeta('/', 'Início');

        $html = $this->view->render('pages.home', $this->sharedViewData($request->path, $meta));

        return Response::html($html);
    }

    public function placeholder(Request $request): Response
    {
        $meta = $this->seo->pageForRoute($request->path) ?? $this->fallbackMeta($request->path, 'Página');

        $html = $this->view->render('pages.placeholder', $this->sharedViewData($request->path, $meta));

        return Response::html($html);
    }

    public function newsShow(Request $request): Response
    {
        $slug = $request->param('slug', '');
        if ($slug === null || $slug === '') {
            return $this->notFound($request);
        }

        $meta = $this->seo->pageForNewsSlug($slug);
        $data = $this->sharedViewData($request->path, $meta);
        $data['slug'] = $slug;

        $html = $this->view->render('pages.placeholder', $data);

        return Response::html($html);
    }

    public function notFound(Request $request): Response
    {
        $meta = $this->fallbackMeta($request->path, 'Página não encontrada', 'noindex, follow');
        $data = $this->sharedViewData('', $meta, includeJsonLd: false);
        $data['currentPath'] = $request->path;

        $html = $this->view->render('errors.404', $data);

        return Response::notFound($html);
    }

    /**
     * @param array<string, mixed> $meta
     * @return array<string, mixed>
     */
    private function sharedViewData(string $navPath, array $meta, bool $includeJsonLd = true): array
    {
        $site = $this->seo->siteConfig();

        return [
            'meta' => array_merge(['robots' => 'index, follow'], $meta),
            'jsonLdBlocks' => $includeJsonLd ? $this->seo->encodedJsonLdForRoute($navPath) : [],
            'site' => $site,
            'app' => $this->config->get('app', []),
            'navItems' => Navigation::primaryItemsForPath($navPath),
            'headquarters' => $this->units->headquarters(),
            'anapolis' => $this->units->bySlug('anapolis'),
            'currentPath' => $navPath,
        ];
    }

    /** @return array<string, mixed> */
    private function fallbackMeta(string $route, string $title, string $robots = 'index, follow'): array
    {
        $site = $this->seo->siteConfig();
        $siteName = (string) ($site['site_name'] ?? 'SETEBAN-GO');
        $baseUrl = rtrim((string) ($site['base_url'] ?? ''), '/');
        $img = $site['imagem_compartilhamento'] ?? [];

        return [
            'rota' => $route,
            'nome' => $title,
            'title' => $title,
            'full_title' => "{$title} | {$siteName}",
            'description' => (string) ($site['slogan'] ?? 'SETEBAN-GO'),
            'canonical' => $baseUrl . $route,
            'robots' => $robots,
            'og_type' => 'website',
            'og_image' => $baseUrl . (string) ($img['url'] ?? '/brand/share/seteban-go-share.png'),
            'og_image_alt' => (string) ($img['alt'] ?? $siteName),
            'og_image_width' => (int) ($img['largura'] ?? 1200),
            'og_image_height' => (int) ($img['altura'] ?? 630),
            'site_name' => $siteName,
            'locale' => (string) ($site['locale'] ?? 'pt_BR'),
            'twitter_card' => (string) ($site['twitter_card'] ?? 'summary_large_image'),
        ];
    }
}
