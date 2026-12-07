<?php

declare(strict_types=1);

namespace Seteban\Controllers;

use Seteban\Config\Config;
use Seteban\Content\CourseRepository;
use Seteban\Content\MarkdownDocumentRepository;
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
        private readonly CourseRepository $courses,
        private readonly MarkdownDocumentRepository $docs,
        private readonly Config $config,
    ) {
    }

    public function home(Request $request): Response
    {
        $meta = $this->seo->pageForRoute('/') ?? $this->fallbackMeta('/', 'Início');
        $allUnits = $this->unitsWithFormattedSchedule();
        $featuredCourse = $this->courses->bySlug('bacharel-livre-em-teologia') ?? ($this->courses->all()[0] ?? null);

        $data = $this->sharedViewData($request->path, $meta);
        $data['units'] = $allUnits;
        $data['featuredCourse'] = $featuredCourse;

        return Response::html($this->view->render('pages.home', $data));
    }

    public function seminario(Request $request): Response
    {
        $meta = $this->seo->pageForRoute('/o-seminario') ?? $this->fallbackMeta('/o-seminario', 'O Seminário');
        $data = $this->sharedViewData($request->path, $meta);
        $data['apresentacao'] = $this->docs->load('institucional/apresentacao.md');
        $data['missaoDoc'] = $this->docs->load('institucional/missao-visao-valores.md');
        $data['units'] = $this->unitsWithFormattedSchedule();

        return Response::html($this->view->render('pages.seminario.index', $data));
    }

    public function historia(Request $request): Response
    {
        $meta = $this->seo->pageForRoute('/o-seminario/historia') ?? $this->fallbackMeta('/o-seminario/historia', 'Nossa história');
        $doc = $this->docs->load('institucional/historia.md');

        $data = $this->sharedViewData($request->path, $meta);
        $data['doc'] = $doc;
        $data['timeline'] = $this->parseTimelineFromMarkdown($doc['sections']['linha-do-tempo']['markdown'] ?? '');

        return Response::html($this->view->render('pages.seminario.historia', $data));
    }

    public function declaracaoFe(Request $request): Response
    {
        $meta = $this->seo->pageForRoute('/o-seminario/declaracao-de-fe') ?? $this->fallbackMeta('/o-seminario/declaracao-de-fe', 'Declaração de Fé');
        $doc = $this->docs->load('institucional/declaracao-de-fe.md');

        $data = $this->sharedViewData($request->path, $meta);
        $data['doc'] = $doc;
        $data['articles'] = $this->parseSubsections($doc['sections']['declaracao-doutrinaria']['markdown'] ?? '');

        return Response::html($this->view->render('pages.seminario.declaracao-de-fe', $data));
    }

    public function diretoria(Request $request): Response
    {
        $meta = $this->seo->pageForRoute('/o-seminario/diretoria') ?? $this->fallbackMeta('/o-seminario/diretoria', 'Diretoria e liderança');
        $doc = $this->docs->load('institucional/diretoria.md');

        $data = $this->sharedViewData($request->path, $meta);
        $data['doc'] = $doc;

        return Response::html($this->view->render('pages.seminario.diretoria', $data));
    }

    public function unidades(Request $request): Response
    {
        $meta = $this->seo->pageForRoute('/o-seminario/unidades') ?? $this->fallbackMeta('/o-seminario/unidades', 'Unidades');
        $data = $this->sharedViewData($request->path, $meta);
        $data['units'] = $this->unitsWithFormattedSchedule();

        return Response::html($this->view->render('pages.seminario.unidades', $data));
    }

    public function coursesIndex(Request $request): Response
    {
        $meta = $this->seo->pageForRoute('/cursos') ?? $this->fallbackMeta('/cursos', 'Cursos de Teologia');
        $selectedModality = trim((string) $request->query('modalidade', ''));
        $filtered = $this->courses->filterByModality($selectedModality);

        $data = $this->sharedViewData($request->path, $meta);
        $data['courses'] = $filtered;
        $data['modalities'] = $this->courses->modalities();
        $data['selectedModality'] = mb_strtolower($selectedModality);
        $data['units'] = $this->unitsWithFormattedSchedule();

        return Response::html($this->view->render('pages.cursos.index', $data));
    }

    public function courseShow(Request $request): Response
    {
        $slug = (string) ($request->param('slug') ?? '');
        $course = $this->courses->bySlug($slug);
        if ($course === null) {
            return $this->notFound($request);
        }

        $route = '/cursos/' . $slug;
        $meta = $this->seo->pageForRoute($route) ?? $this->fallbackMeta($route, (string) ($course['nome'] ?? 'Curso'));
        $curriculum = $this->courses->curriculumGroups($course);

        $courseUnits = [];
        foreach ($course['unidades'] ?? [] as $unitSlug) {
            $unit = $this->units->bySlug((string) $unitSlug);
            if ($unit !== null) {
                $unit['horario_formatado'] = UnitRepository::formatSchedule($unit);
                $courseUnits[] = $unit;
            }
        }

        $data = $this->sharedViewData($route, $meta);
        $data['course'] = $course;
        $data['curriculum'] = $curriculum;
        $data['courseUnits'] = $courseUnits;

        return Response::html($this->view->render('pages.cursos.show', $data));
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

    /** @return list<array<string, mixed>> */
    private function unitsWithFormattedSchedule(): array
    {
        $result = [];
        foreach ($this->units->all() as $unit) {
            $unit['horario_formatado'] = UnitRepository::formatSchedule($unit);
            $result[] = $unit;
        }

        return $result;
    }

    /** @return list<array{date: string, text: string}> */
    private function parseTimelineFromMarkdown(string $markdown): array
    {
        $items = [];
        foreach (preg_split('/\R/', $markdown) ?: [] as $line) {
            $trimmed = trim($line);
            if (!str_starts_with($trimmed, '|') || preg_match('/^\|[\s:\-|]+\|$/', $trimmed)) {
                continue;
            }
            $cols = array_map('trim', explode('|', trim($trimmed, '|')));
            if (count($cols) >= 2 && mb_strtolower($cols[0]) !== 'data') {
                $items[] = ['date' => $cols[0], 'text' => $cols[1]];
            }
        }

        return $items;
    }

    /** @return list<array{title: string, body: string}> */
    private function parseSubsections(string $markdown): array
    {
        $items = [];
        $currentTitle = null;
        $buffer = [];

        foreach (preg_split('/\R/', $markdown) ?: [] as $line) {
            if (preg_match('/^###\s+(.+)$/', trim($line), $m)) {
                if ($currentTitle !== null) {
                    $items[] = ['title' => $currentTitle, 'body' => trim(implode(' ', $buffer))];
                }
                $currentTitle = trim($m[1]);
                $buffer = [];
            } elseif ($currentTitle !== null && trim($line) !== '') {
                $buffer[] = trim($line);
            }
        }

        if ($currentTitle !== null) {
            $items[] = ['title' => $currentTitle, 'body' => trim(implode(' ', $buffer))];
        }

        return $items;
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
