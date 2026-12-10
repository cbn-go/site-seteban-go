<?php

declare(strict_types=1);

namespace Seteban\Controllers;

use Closure;
use Seteban\Content\Blog\BlogRepository;
use Seteban\Content\Blog\PreviewSigner;
use Seteban\Content\SeoRepository;
use Seteban\Http\Request;
use Seteban\Http\Response;
use Seteban\View\ViewRendererInterface;

/**
 * Blog lido do painel (#36): lista, categoria, postagem, pré-visualização e RSS.
 */
final class BlogController
{
    private const FEED_SIZE = 20;

    /** @param (Closure(): int)|null $clock */
    public function __construct(
        private readonly ViewRendererInterface $view,
        private readonly SeoRepository $seo,
        private readonly BlogRepository $blog,
        private readonly PageController $pages,
        private readonly PreviewSigner $signer,
        private readonly ?Closure $clock = null,
    ) {
    }

    public function index(Request $request): Response
    {
        return $this->renderList($request, null);
    }

    public function category(Request $request): Response
    {
        $category = $this->blog->category((string) $request->param('slug', ''));
        if ($category === null) {
            return $this->pages->notFound($request);
        }

        return $this->renderList($request, $category);
    }

    public function show(Request $request): Response
    {
        $slug = (string) $request->param('slug', '');

        $preview = $this->previewPost($request, $slug);
        if ($preview !== null) {
            return $this->renderPost($request, $preview, true)
                ->withHeader('Cache-Control', 'no-store, private')
                ->withHeader('X-Robots-Tag', 'noindex, nofollow');
        }

        $found = $this->blog->find($slug);
        if ($found === null) {
            return $this->pages->notFound($request);
        }
        if (isset($found['redirect'])) {
            return Response::redirect('/blog/' . $found['redirect'], 301);
        }

        return $this->renderPost($request, $found['post'], false);
    }

    public function feed(Request $request): Response
    {
        $site = $this->seo->siteConfig();
        $baseUrl = rtrim((string) ($site['base_url'] ?? ''), '/');
        $siteName = (string) ($site['site_name'] ?? 'SETEBAN-GO');
        $listMeta = $this->seo->pageForBlogList(null, 1, 1);
        $posts = $this->blog->latest(self::FEED_SIZE);

        $esc = static fn (string $value): string => htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $rssDate = static fn (?string $iso): string => $iso !== null && strtotime($iso) !== false ? date(DATE_RSS, (int) strtotime($iso)) : date(DATE_RSS);

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">',
            '<channel>',
            '<title>' . $esc("Blog do {$siteName}") . '</title>',
            '<link>' . $esc($baseUrl . '/blog') . '</link>',
            '<description>' . $esc((string) ($listMeta['description'] ?? '')) . '</description>',
            '<language>pt-BR</language>',
            '<atom:link href="' . $esc($baseUrl . '/blog/feed.xml') . '" rel="self" type="application/rss+xml"/>',
        ];
        if ($posts !== []) {
            $lines[] = '<lastBuildDate>' . $rssDate($posts[0]['atualizado_em'] ?? $posts[0]['publicado_em'] ?? null) . '</lastBuildDate>';
        }

        foreach ($posts as $post) {
            $url = $baseUrl . $post['url'];
            $lines[] = '<item>';
            $lines[] = '<title>' . $esc((string) $post['titulo']) . '</title>';
            $lines[] = '<link>' . $esc($url) . '</link>';
            $lines[] = '<guid isPermaLink="true">' . $esc($url) . '</guid>';
            $lines[] = '<pubDate>' . $rssDate($post['publicado_em'] ?? null) . '</pubDate>';
            if (isset($post['categoria']['nome'])) {
                $lines[] = '<category>' . $esc((string) $post['categoria']['nome']) . '</category>';
            }
            $lines[] = '<description>' . $esc((string) $post['resumo_exibicao']) . '</description>';
            $lines[] = '</item>';
        }

        $lines[] = '</channel>';
        $lines[] = '</rss>';

        return Response::xml(implode("\n", $lines) . "\n", 'application/rss+xml');
    }

    /** @param array{slug: string, nome: string, total: int}|null $category */
    private function renderList(Request $request, ?array $category): Response
    {
        $rawPage = $request->query('pagina');
        if ($rawPage !== null && preg_match('/^[1-9]\d{0,3}$/', $rawPage) !== 1) {
            return $this->pages->notFound($request);
        }
        $page = $rawPage === null ? 1 : (int) $rawPage;

        $result = $this->blog->paginate($page, $category['slug'] ?? null);
        if ($result === null) {
            return $this->pages->notFound($request);
        }

        $meta = $this->seo->pageForBlogList($category, $result['page'], $result['pages']);
        $data = $this->pages->sharedViewData('/blog', $meta, includeJsonLd: false);
        $data['jsonLdBlocks'] = $this->seo->encodeJsonLd($this->seo->blogListJsonLd($category));
        $data['posts'] = $result['items'];
        $data['pagination'] = $result;
        $data['categories'] = $this->blog->categories();
        $data['activeCategory'] = $category;
        $data['basePath'] = $category === null ? '/blog' : '/blog/categoria/' . $category['slug'];

        return Response::html($this->view->render('pages.blog.index', $data));
    }

    /** @param array<string, mixed> $post */
    private function renderPost(Request $request, array $post, bool $preview): Response
    {
        $meta = $this->seo->pageForBlogPost($post, $preview);
        $data = $this->pages->sharedViewData('/blog', $meta, includeJsonLd: false);
        $data['jsonLdBlocks'] = $preview ? [] : $this->seo->encodeJsonLd($this->seo->blogPostJsonLd($post));
        $data['post'] = $post;
        $data['related'] = $preview ? [] : $this->blog->related($post, 3);
        $data['isPreview'] = $preview;
        $data['shareUrl'] = (string) $meta['canonical'];

        return Response::html($this->view->render('pages.blog.show', $data));
    }

    /**
     * Postagem da pré-visualização assinada pelo painel, ou `null` se o link não
     * for de prévia ou não for válido (nesse caso vale a regra pública normal).
     *
     * @return array<string, mixed>|null
     */
    private function previewPost(Request $request, string $slug): ?array
    {
        $id = $request->query('preview_id');
        $expires = $request->query('expires');
        $signature = $request->query('signature');
        if ($id === null || $expires === null || $signature === null) {
            return null;
        }
        if (preg_match('/^\d{1,10}$/', $id) !== 1 || preg_match('/^\d{1,12}$/', $expires) !== 1) {
            return null;
        }

        $now = $this->clock !== null ? ($this->clock)() : time();
        if (!$this->signer->isValid((int) $id, $slug, (int) $expires, $signature, $now)) {
            return null;
        }

        $post = $this->blog->preview((int) $id);

        return $post !== null && $post['slug'] === $slug ? $post : null;
    }
}
