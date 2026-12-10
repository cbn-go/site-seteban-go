<?php

declare(strict_types=1);

namespace Tests\Unit\Blog;

use PHPUnit\Framework\TestCase;
use Seteban\Content\Blog\BlogRepository;
use Seteban\Content\Source\DatabaseContentReader;
use Tests\Support\PanelContentDatabase;
use Tests\Support\SnapshotContentSource;

final class BlogRepositoryTest extends TestCase
{
    private SnapshotContentSource $source;

    protected function setUp(): void
    {
        $pdo = PanelContentDatabase::create();
        $reader = new DatabaseContentReader($pdo, 'https://m');
        $this->source = new SnapshotContentSource($reader->snapshot(), [4 => $reader->previewPost(4)]);
    }

    public function testVisibilityFollowsThePanelRuleAtRequestTime(): void
    {
        $repo = $this->repo('2026-12-10 12:00:00');
        self::assertSame(['formatura-2026', 'aula-inaugural-2027', 'boas-vindas'], array_column($repo->visible(), 'slug'));

        // O agendado de 2099 entra sozinho quando chega a hora, sem mudar a versão do conteúdo.
        $later = $this->repo('2099-01-01 08:00:00');
        self::assertSame('retiro-2099', $later->visible()[0]['slug']);

        // Antes da data do agendado de 01/12, ele ainda não aparece.
        $before = $this->repo('2026-11-30 23:59:59');
        self::assertNotContains('formatura-2026', array_column($before->visible(), 'slug'));
    }

    public function testDisplayFieldsUseSummaryOrBodyExcerpt(): void
    {
        $posts = array_column($this->repo()->visible(), null, 'slug');

        self::assertSame('A aula inaugural abre o ano letivo na sede.', $posts['aula-inaugural-2027']['resumo_exibicao']);
        self::assertStringStartsWith('A cerimônia de formatura reuniu alunos', $posts['formatura-2026']['resumo_exibicao']);
        self::assertSame('20 de novembro de 2026', $posts['aula-inaugural-2027']['data_exibicao']);
        self::assertSame('/blog/aula-inaugural-2027', $posts['aula-inaugural-2027']['url']);
    }

    public function testPaginationAndCategoryFilter(): void
    {
        $repo = $this->repo();

        $page = $repo->paginate(1, null, 2);
        self::assertSame(['formatura-2026', 'aula-inaugural-2027'], array_column($page['items'], 'slug'));
        self::assertSame(2, $page['pages']);
        self::assertSame(3, $page['total']);
        self::assertSame(['boas-vindas'], array_column($repo->paginate(2, null, 2)['items'], 'slug'));
        self::assertNull($repo->paginate(3, null, 2));
        self::assertNull($repo->paginate(0));

        self::assertSame(['boas-vindas'], array_column($repo->paginate(1, 'avisos')['items'], 'slug'));
        // Lista vazia ainda tem a página 1 (com o aviso "Em breve").
        self::assertSame(0, $repo->paginate(1, 'artigos')['total']);
    }

    public function testCategoriesOnlyWithVisiblePosts(): void
    {
        $repo = $this->repo();

        self::assertSame(['avisos', 'eventos', 'formaturas'], array_column($repo->categories(), 'slug'));
        self::assertNull($repo->category('artigos'), 'Artigos não tem postagem visível');
        self::assertSame('Eventos', $repo->category('eventos')['nome']);
    }

    public function testFindHandlesCurrentOldAndHiddenSlugs(): void
    {
        $repo = $this->repo();

        self::assertSame('aula-inaugural-2027', $repo->find('aula-inaugural-2027')['post']['slug']);
        self::assertSame(['redirect' => 'aula-inaugural-2027'], $repo->find('aula-inaugural'));
        self::assertNull($repo->find('rascunho-secreto'), 'Rascunho nunca aparece');
        self::assertNull($repo->find('rascunho-antigo'), 'Slug antigo de rascunho não redireciona');
        self::assertNull($repo->find('retiro-2099'), 'Agendado futuro é 404');
        self::assertNull($repo->find('nao-existe'));
    }

    public function testRelatedPrefersSameCategoryThenRecent(): void
    {
        $repo = $this->repo();
        $post = $repo->find('aula-inaugural-2027')['post'];

        self::assertSame(['formatura-2026', 'boas-vindas'], array_column($repo->related($post), 'slug'));
    }

    public function testHomePutsFeaturedFirst(): void
    {
        $repo = $this->repo();

        self::assertSame(['formatura-2026', 'aula-inaugural-2027'], array_column($repo->forHome(2), 'slug'));
    }

    public function testPreviewReturnsDraftWithDisplayFields(): void
    {
        $preview = $this->repo()->preview(4);

        self::assertSame('rascunho-secreto', $preview['slug']);
        self::assertSame('/blog/rascunho-secreto', $preview['url']);
        self::assertNull($this->repo()->preview(1));
    }

    private function repo(string $now = '2026-12-10 12:00:00'): BlogRepository
    {
        $time = (int) strtotime($now);

        return new BlogRepository($this->source, static fn (): int => $time);
    }
}
