<?php

declare(strict_types=1);

namespace Seteban\Controllers;

use Seteban\Config\Config;
use Seteban\Content\SeoRepository;
use Seteban\Http\Request;
use Seteban\Http\Response;
use Seteban\View\ViewRendererInterface;

final class PageController
{
    public function __construct(
        private readonly ViewRendererInterface $view,
        private readonly SeoRepository $seo,
        private readonly Config $config,
    ) {
    }

    public function home(Request $request): Response
    {
        $site = $this->seo->siteConfig();
        $meta = $this->seo->pageForRoute('/') ?? $this->fallbackMeta('/', 'Início');

        $html = $this->view->render('pages.home', [
            'meta' => $meta,
            'site' => $site,
            'app' => $this->config->get('app', []),
            'currentPath' => $request->path,
        ]);

        return Response::html($html);
    }

    public function placeholder(Request $request): Response
    {
        $site = $this->seo->siteConfig();
        $meta = $this->seo->pageForRoute($request->path) ?? $this->fallbackMeta($request->path, 'Página');

        $html = $this->view->render('pages.placeholder', [
            'meta' => $meta,
            'site' => $site,
            'app' => $this->config->get('app', []),
            'currentPath' => $request->path,
        ]);

        return Response::html($html);
    }

    public function newsShow(Request $request): Response
    {
        $slug = $request->param('slug', '');
        if ($slug === null || $slug === '') {
            return $this->notFound($request);
        }

        $site = $this->seo->siteConfig();
        $meta = $this->seo->pageForNewsSlug($slug);

        $html = $this->view->render('pages.placeholder', [
            'meta' => $meta,
            'site' => $site,
            'app' => $this->config->get('app', []),
            'currentPath' => $request->path,
            'slug' => $slug,
        ]);

        return Response::html($html);
    }

    public function notFound(Request $request): Response
    {
        $site = $this->seo->siteConfig();
        $meta = $this->fallbackMeta($request->path, 'Página não encontrada');

        $html = $this->view->render('errors.404', [
            'meta' => $meta,
            'site' => $site,
            'currentPath' => $request->path,
        ]);

        return Response::notFound($html);
    }

    /** @return array<string, mixed> */
    private function fallbackMeta(string $route, string $title): array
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
