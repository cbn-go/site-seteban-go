<?php

declare(strict_types=1);

namespace Tests\Feature;

use PDO;
use PHPUnit\Framework\TestCase;
use Seteban\Application;
use Seteban\Config\Config;
use Seteban\Content\Source\DatabaseContentReader;
use Seteban\Http\Request;
use Seteban\Http\Response;
use Seteban\Security\ArraySessionStore;
use Tests\Support\PanelContentDatabase;
use Tests\Support\RecordingEnrollmentRepository;
use Tests\Support\SnapshotContentSource;

/**
 * Páginas do blog com o conteúdo do painel (#36), sem MySQL: o snapshot vem do
 * SQLite de teste. Visíveis: formatura-2026 (agendado vencido), aula-inaugural-2027
 * e boas-vindas; invisíveis: retiro-2099 (agendado futuro) e rascunho-secreto.
 */
final class BlogPagesTest extends TestCase
{
    private const SECRET = 'segredo-de-teste';

    public function testListShowsVisiblePostsWithCategoriesAndNoDrafts(): void
    {
        $response = $this->get('/blog');

        self::assertSame(200, $response->statusCode);
        self::assertStringContainsString('Aula inaugural de 2027', $response->body);
        self::assertStringContainsString('Formatura da turma 2026', $response->body);
        self::assertStringContainsString('Boas-vindas aos novos alunos', $response->body);
        self::assertStringNotContainsString('Rascunho secreto', $response->body);
        self::assertStringNotContainsString('Retiro de 2099', $response->body);
        self::assertStringContainsString('href="/blog/categoria/eventos"', $response->body);
        self::assertStringNotContainsString('href="/blog/categoria/artigos"', $response->body, 'Categoria sem postagem visível');
        self::assertStringContainsString('<time datetime="2026-11-20T10:00:00', $response->body);
        self::assertStringContainsString('alt="Alunos no auditório da sede"', $response->body);
        self::assertStringNotContainsString('Em breve novas postagens', $response->body);
    }

    public function testPaginationShowsNinePerPage(): void
    {
        $extra = static function (PDO $pdo): void {
            $stmt = $pdo->prepare("INSERT INTO seteban_posts (categoria_id, titulo, slug, corpo, autor_nome, status, publicado_em, destaque_home, updated_at)
                VALUES (1, ?, ?, '<p>Texto.</p>', 'Secretaria', 'publicado', ?, 0, ?)");
            for ($i = 1; $i <= 7; $i++) {
                $date = sprintf('2026-09-%02d 10:00:00', $i);
                $stmt->execute(["Aviso {$i}", "aviso-{$i}", $date, $date]);
            }
        };

        $first = $this->get('/blog', $extra);
        self::assertSame(9, substr_count($first->body, 'class="post-card'));
        self::assertStringContainsString('<link rel="next" href="https://seteban.cbngo.org.br/blog?pagina=2">', $first->body);
        self::assertStringContainsString('aria-label="Paginação"', $first->body);

        $second = $this->get('/blog?pagina=2', $extra);
        self::assertSame(200, $second->statusCode);
        self::assertSame(1, substr_count($second->body, 'class="post-card'));
        self::assertStringContainsString('<link rel="canonical" href="https://seteban.cbngo.org.br/blog?pagina=2">', $second->body);
        self::assertStringContainsString('<link rel="prev" href="https://seteban.cbngo.org.br/blog">', $second->body);
        self::assertStringContainsString('página 2', $second->body);

        self::assertSame(404, $this->get('/blog?pagina=3', $extra)->statusCode);
        self::assertSame(404, $this->get('/blog?pagina=abc')->statusCode);
        self::assertSame(404, $this->get('/blog?pagina=0')->statusCode);
    }

    public function testCategoryFiltersAndUnknownCategoryIs404(): void
    {
        $response = $this->get('/blog/categoria/eventos');

        self::assertSame(200, $response->statusCode);
        self::assertStringContainsString('Aula inaugural de 2027', $response->body);
        self::assertStringNotContainsString('Boas-vindas aos novos alunos', $response->body);
        self::assertStringContainsString('<title>Eventos | Blog e agenda | SETEBAN-GO</title>', $response->body);
        self::assertStringContainsString('aria-current="page"', $response->body);
        self::assertStringContainsString('https://seteban.cbngo.org.br/blog/categoria/eventos', $response->body);

        self::assertSame(404, $this->get('/blog/categoria/artigos')->statusCode);
        self::assertSame(404, $this->get('/blog/categoria/nao-existe')->statusCode);
    }

    public function testPostPageHasContentShareRelatedAndSeo(): void
    {
        $response = $this->get('/blog/aula-inaugural-2027');

        self::assertSame(200, $response->statusCode);
        self::assertStringContainsString('<h1 class="mt-3 text-white">Aula inaugural de 2027</h1>', $response->body);
        self::assertStringContainsString('Pr. Lucas', $response->body);
        self::assertStringContainsString('20 de novembro de 2026', $response->body);
        self::assertStringContainsString('<h2>Programação</h2>', $response->body);
        self::assertStringNotContainsString('alert(1)', $response->body);
        self::assertStringContainsString('https://wa.me/?text=', $response->body);
        self::assertStringContainsString('facebook.com/sharer/sharer.php?u=https%3A%2F%2Fseteban.cbngo.org.br%2Fblog%2Faula-inaugural-2027', $response->body);
        self::assertStringContainsString('data-copy-link="https://seteban.cbngo.org.br/blog/aula-inaugural-2027"', $response->body);
        self::assertStringContainsString('Leia também', $response->body);

        self::assertStringContainsString('<link rel="canonical" href="https://seteban.cbngo.org.br/blog/aula-inaugural-2027">', $response->body);
        self::assertStringContainsString('<meta name="description" content="A aula inaugural abre o ano letivo na sede.">', $response->body);
        self::assertStringContainsString('<meta property="og:type" content="article">', $response->body);
        self::assertStringContainsString('<meta property="og:image" content="https://painel.exemplo.org/storage/seteban/blog/aula-inaugural.webp">', $response->body);
        self::assertStringContainsString('<meta property="og:image:width" content="1600">', $response->body);
        self::assertStringContainsString('<meta property="article:published_time" content="2026-11-20T10:00:00', $response->body);
        self::assertStringContainsString('<meta name="robots" content="index, follow">', $response->body);

        $blocks = $this->jsonLd($response->body);
        $posting = $blocks['BlogPosting'];
        self::assertSame('Aula inaugural de 2027', $posting['headline']);
        self::assertSame(['https://painel.exemplo.org/storage/seteban/blog/aula-inaugural.webp'], $posting['image']);
        self::assertStringStartsWith('2026-11-20T10:00:00', $posting['datePublished']);
        self::assertStringStartsWith('2026-11-21T08:30:00', $posting['dateModified']);
        self::assertSame(['@type' => 'Person', 'name' => 'Pr. Lucas'], $posting['author']);
        self::assertSame('EducationalOrganization', $posting['publisher']['@type']);
        self::assertSame('Eventos', $posting['articleSection']);
        self::assertSame('https://seteban.cbngo.org.br/blog/aula-inaugural-2027', $posting['mainEntityOfPage']['@id']);
        self::assertSame(
            ['Início', 'Blog', 'Eventos', 'Aula inaugural de 2027'],
            array_column($blocks['BreadcrumbList']['itemListElement'], 'name')
        );
    }

    public function testSeoTitleAndDescriptionFromPanelWin(): void
    {
        $response = $this->get('/blog/boas-vindas');

        self::assertStringContainsString('<title>Boas-vindas 2026 | SETEBAN-GO</title>', $response->body);
        self::assertStringContainsString('<meta name="description" content="Mensagem da direção aos novos alunos do SETEBAN-GO.">', $response->body);
        // Sem capa: imagem padrão de compartilhamento do site.
        self::assertStringContainsString('<meta property="og:image" content="https://seteban.cbngo.org.br/brand/share/', $response->body);
    }

    public function testHiddenPostsAre404AndOldSlugRedirects(): void
    {
        self::assertSame(404, $this->get('/blog/rascunho-secreto')->statusCode);
        self::assertSame(404, $this->get('/blog/retiro-2099')->statusCode);
        self::assertSame(404, $this->get('/blog/rascunho-antigo')->statusCode);
        self::assertSame(404, $this->get('/blog/nao-existe')->statusCode);

        $old = $this->get('/blog/aula-inaugural');
        self::assertSame(301, $old->statusCode);
        self::assertSame('/blog/aula-inaugural-2027', $old->headers['Location'] ?? null);
    }

    public function testSignedPreviewShowsDraftWithNoindex(): void
    {
        $expires = time() + 600;
        $signature = hash_hmac('sha256', "4|rascunho-secreto|{$expires}", self::SECRET);
        $response = $this->get("/blog/rascunho-secreto?preview_id=4&expires={$expires}&signature={$signature}");

        self::assertSame(200, $response->statusCode);
        self::assertStringContainsString('Rascunho secreto', $response->body);
        self::assertStringContainsString('Pré-visualização', $response->body);
        self::assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $response->body);
        self::assertSame('no-store, private', $response->headers['Cache-Control'] ?? null);
        self::assertSame('noindex, nofollow', $response->headers['X-Robots-Tag'] ?? null);
        self::assertStringNotContainsString('application/ld+json', $response->body);
    }

    public function testInvalidOrExpiredPreviewIs404(): void
    {
        $expired = time() - 1;
        $expiredSig = hash_hmac('sha256', "4|rascunho-secreto|{$expired}", self::SECRET);
        self::assertSame(404, $this->get("/blog/rascunho-secreto?preview_id=4&expires={$expired}&signature={$expiredSig}")->statusCode);

        $expires = time() + 600;
        self::assertSame(404, $this->get("/blog/rascunho-secreto?preview_id=4&expires={$expires}&signature=" . str_repeat('a', 64))->statusCode);

        // Assinatura válida para outro slug não abre o rascunho.
        $otherSig = hash_hmac('sha256', "4|aula-inaugural-2027|{$expires}", self::SECRET);
        $other = $this->get("/blog/aula-inaugural-2027?preview_id=4&expires={$expires}&signature={$otherSig}");
        self::assertStringNotContainsString('Rascunho secreto', $other->body);

        // Sem segredo configurado, nenhuma prévia é aceita.
        $sig = hash_hmac('sha256', "4|rascunho-secreto|{$expires}", '');
        self::assertSame(404, $this->get("/blog/rascunho-secreto?preview_id=4&expires={$expires}&signature={$sig}", null, '')->statusCode);
    }

    public function testRssFeedIsValidXml(): void
    {
        $response = $this->get('/blog/feed.xml');

        self::assertSame(200, $response->statusCode);
        self::assertSame('application/rss+xml; charset=UTF-8', $response->headers['Content-Type'] ?? null);
        $xml = simplexml_load_string($response->body);
        self::assertNotFalse($xml);
        self::assertSame('2.0', (string) $xml['version']);
        $items = $xml->channel->item;
        self::assertCount(3, $items);
        self::assertSame('Formatura da turma 2026', (string) $items[0]->title);
        self::assertSame('https://seteban.cbngo.org.br/blog/formatura-2026', (string) $items[0]->link);
        self::assertStringNotContainsString('Rascunho', $response->body);
    }

    public function testSitemapListsPagesCoursesCategoriesAndPostsWithLastmod(): void
    {
        $response = $this->get('/sitemap.xml');

        self::assertSame(200, $response->statusCode);
        $xml = simplexml_load_string($response->body);
        self::assertNotFalse($xml);
        $urls = [];
        foreach ($xml->url as $url) {
            $urls[(string) $url->loc] = (string) $url->lastmod;
        }

        self::assertArrayHasKey('https://seteban.cbngo.org.br/', $urls);
        self::assertArrayHasKey('https://seteban.cbngo.org.br/contato', $urls);
        self::assertArrayHasKey('https://seteban.cbngo.org.br/cursos/bacharel-livre-em-teologia', $urls);
        self::assertArrayNotHasKey('https://seteban.cbngo.org.br/cursos/teologia-basica', $urls);
        self::assertArrayHasKey('https://seteban.cbngo.org.br/blog/categoria/eventos', $urls);
        self::assertStringStartsWith('2026-11-21T08:30:00', $urls['https://seteban.cbngo.org.br/blog/aula-inaugural-2027']);
        self::assertArrayNotHasKey('https://seteban.cbngo.org.br/blog/rascunho-secreto', $urls);
        self::assertArrayNotHasKey('https://seteban.cbngo.org.br/blog/retiro-2099', $urls);
        foreach (array_keys($urls) as $loc) {
            self::assertStringNotContainsString('[', $loc);
        }
    }

    public function testHomeShowsFeaturedPostFirst(): void
    {
        $response = $this->get('/');

        self::assertStringContainsString('id="do-blog"', $response->body);
        $featured = strpos($response->body, 'Formatura da turma 2026');
        $other = strpos($response->body, 'Aula inaugural de 2027');
        self::assertNotFalse($featured);
        self::assertNotFalse($other);
        self::assertLessThan($other, $featured);
        self::assertStringContainsString('<link rel="alternate" type="application/rss+xml"', $response->body);
    }

    public function testHomeWithoutPostsHidesTheSection(): void
    {
        $response = $this->get('/', static fn (PDO $pdo) => $pdo->exec("UPDATE seteban_posts SET status = 'rascunho'"));

        self::assertStringNotContainsString('id="do-blog"', $response->body);
        self::assertStringContainsString('Em breve novas postagens', $this->get('/blog', static fn (PDO $pdo) => $pdo->exec("UPDATE seteban_posts SET status = 'rascunho'"))->body);
    }

    /**
     * @param (callable(PDO): mixed)|null $prepare
     */
    private function get(string $uri, ?callable $prepare = null, string $secret = self::SECRET): Response
    {
        parse_str((string) parse_url($uri, PHP_URL_QUERY), $query);

        return $this->app($prepare, $secret)->handle(new Request('GET', $uri, array_map('strval', $query)));
    }

    /** @param (callable(PDO): mixed)|null $prepare */
    private function app(?callable $prepare, string $secret): Application
    {
        $pdo = PanelContentDatabase::create();
        if ($prepare !== null) {
            $prepare($pdo);
        }
        $reader = new DatabaseContentReader($pdo, 'https://painel.exemplo.org/storage/seteban');
        $content = new SnapshotContentSource($reader->snapshot(), [4 => $reader->previewPost(4)]);

        $root = dirname(__DIR__, 2);
        $settings = Config::fromDirectory($root . '/config')->all();
        $settings['database']['blog_preview_secret'] = $secret;

        return new Application(
            $root,
            new Config($settings),
            null,
            new ArraySessionStore(),
            null,
            new RecordingEnrollmentRepository(),
            null,
            $content,
        );
    }

    /** @return array<string, array<string, mixed>> blocos JSON-LD por @type */
    private function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.+?)</script>#s', $html, $matches);
        $blocks = [];
        foreach ($matches[1] as $json) {
            $decoded = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
            $blocks[$decoded['@type']] = $decoded;
        }

        return $blocks;
    }
}
