<?php

declare(strict_types=1);

namespace Tests\Unit\Content;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Seteban\Content\Source\DatabaseContentReader;
use Tests\Support\PanelContentDatabase;

final class DatabaseContentReaderTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $snapshot;

    protected function setUp(): void
    {
        $reader = new DatabaseContentReader(
            PanelContentDatabase::create(),
            'https://painel.exemplo.org/storage/seteban/',
            new DateTimeImmutable('2026-12-10'),
        );
        $this->snapshot = $reader->snapshot();
    }

    public function testReadsVersion(): void
    {
        self::assertSame(7, $this->snapshot['versao']);
    }

    public function testMapsActiveUnitsInDisplayOrderWithAddressPhotoAndSchedules(): void
    {
        $units = $this->snapshot['unidades'];
        self::assertSame(['sede', 'anapolis'], array_column($units, 'slug'), 'Unidade inativa fica de fora');

        $sede = $units[0];
        self::assertSame('Av. Independência, nº 4565', $sede['endereco']);
        self::assertSame('Setor Central', $sede['bairro']);
        self::assertSame('https://painel.exemplo.org/storage/seteban/unidades/sede.webp', $sede['foto']['src']);
        self::assertSame('Fachada da sede', $sede['foto']['alt']);
        self::assertSame(1200, $sede['foto']['largura']);
        self::assertSame([
            ['dias' => ['seg', 'ter', 'qui'], 'inicio' => '19:30', 'fim' => '20:50'],
            ['dias' => ['seg', 'ter', 'qui'], 'inicio' => '21:00', 'fim' => '22:20'],
        ], $sede['aulas']);
        self::assertSame('(62) 98163-1570', $sede['contatos']['whatsapp']);
        self::assertSame('Segunda, terça e quinta, 19h–22h (exceto feriados)', $sede['contatos']['atendimento']);

        $anapolis = $units[1];
        self::assertNull($anapolis['aulas']);
        self::assertNull($anapolis['contatos']);
        self::assertNull($anapolis['foto']);
    }

    public function testKeepsSiteAbsoluteAndRemotePhotoUrlsWithoutPrefixingPanelMedia(): void
    {
        $pdo = PanelContentDatabase::create();
        $pdo->exec("UPDATE seteban_unidades SET foto_caminho = '/img/fotos/sede-fachada-iv-igreja-batista.jpg' WHERE slug = 'sede'");
        $sitePhoto = (new DatabaseContentReader($pdo, 'https://painel.exemplo.org/storage/seteban', new DateTimeImmutable('2026-12-10')))->snapshot();
        self::assertSame('/img/fotos/sede-fachada-iv-igreja-batista.jpg', $sitePhoto['unidades'][0]['foto']['src']);

        $pdo->exec("UPDATE seteban_unidades SET foto_caminho = 'https://cdn.exemplo.org/sede.jpg' WHERE slug = 'sede'");
        $remotePhoto = (new DatabaseContentReader($pdo, 'https://painel.exemplo.org/storage/seteban', new DateTimeImmutable('2026-12-10')))->snapshot();
        self::assertSame('https://cdn.exemplo.org/sede.jpg', $remotePhoto['unidades'][0]['foto']['src']);
    }

    public function testMapsActiveCoursesWithOrderedSubjectsAndActiveUnitsOnly(): void
    {
        $courses = $this->snapshot['cursos'];
        self::assertSame(['bacharel-livre-em-teologia'], array_column($courses, 'slug'));

        $course = $courses[0];
        self::assertSame(['sede', 'anapolis'], $course['unidades']);
        self::assertSame(['Vocacionados', 'Líderes'], $course['publico']);
        self::assertSame(2400, $course['carga_horaria_total']);
        self::assertSame(3, $course['total_disciplinas']);
        self::assertTrue($course['inclui_projeto_final']);
        self::assertSame(
            ['Projeto Final', 'Português', 'Hermenêutica', 'Teologia Sistemática'],
            array_column($course['disciplinas'], 'nome')
        );
        self::assertNull($course['disciplinas'][1]['ementa'], 'Ementa vazia vira null');
    }

    public function testInvestmentKeepsCurrentPricesAndUnitOverrides(): void
    {
        $investment = $this->snapshot['cursos'][0]['investimento'];

        self::assertSame(['Matrícula', 'Mensalidade'], array_column($investment['geral'], 'descricao'), 'Futuro e vencido ficam de fora');
        self::assertSame('R$ 320,00', $investment['geral'][1]['valor']);
        self::assertSame(12, $investment['geral'][1]['parcelas']);
        self::assertSame('Pagamento até o dia 10', $investment['geral'][1]['observacao']);

        self::assertSame(['anapolis'], array_keys($investment['por_unidade']));
        self::assertSame('R$ 280,00', $investment['por_unidade']['anapolis'][1]['valor']);
        self::assertSame('R$ 150,00', $investment['por_unidade']['anapolis'][0]['valor']);
    }

    public function testInvestmentIsNullWhenCourseHidesPrices(): void
    {
        $pdo = PanelContentDatabase::create();
        $pdo->exec('UPDATE seteban_cursos SET exibir_valores_site = 0');
        $snapshot = (new DatabaseContentReader($pdo, 'https://m', new DateTimeImmutable('2026-12-10')))->snapshot();

        self::assertNull($snapshot['cursos'][0]['investimento']);
    }

    public function testReadsContact(): void
    {
        $contact = $this->snapshot['contato'];
        self::assertSame('+5562999998888', $contact['whatsapp_e164']);
        self::assertSame('inscricoes@painel.org', $contact['email_inscricoes']);
        self::assertSame('https://www.youtube.com/@painel', $contact['youtube_url']);
    }

    public function testBlogHasPublishedAndScheduledPostsButNeverDrafts(): void
    {
        $blog = $this->snapshot['blog'];

        self::assertSame(
            ['retiro-2099', 'formatura-2026', 'aula-inaugural-2027', 'boas-vindas'],
            array_column($blog['posts'], 'slug'),
            'Mais recentes primeiro; o agendado futuro entra e é filtrado na requisição'
        );
        self::assertNotContains('rascunho-secreto', array_column($blog['posts'], 'slug'));
        self::assertSame(['avisos', 'eventos', 'artigos', 'formaturas'], array_column($blog['categorias'], 'slug'));
        self::assertSame(['aula-inaugural' => 'aula-inaugural-2027', 'rascunho-antigo' => 'rascunho-secreto'], $blog['redirecionamentos']);
    }

    public function testBlogPostIsMappedWithCoverCategoryDatesAndSanitizedBody(): void
    {
        $posts = array_column($this->snapshot['blog']['posts'], null, 'slug');
        $post = $posts['aula-inaugural-2027'];

        self::assertSame('Aula inaugural de 2027', $post['titulo']);
        self::assertSame('Pr. Lucas', $post['autor']);
        self::assertSame(['slug' => 'eventos', 'nome' => 'Eventos'], $post['categoria']);
        self::assertSame('https://painel.exemplo.org/storage/seteban/blog/aula-inaugural.webp', $post['capa']['src']);
        self::assertSame(1600, $post['capa']['largura']);
        self::assertStringStartsWith('2026-11-20T10:00:00', $post['publicado_em']);
        self::assertStringStartsWith('2026-11-21T08:30:00', $post['atualizado_em']);
        self::assertFalse($post['destaque']);

        self::assertStringNotContainsString('<script', $post['corpo']);
        self::assertStringNotContainsString('javascript:', $post['corpo']);
        self::assertStringNotContainsString('onclick', $post['corpo']);
        self::assertStringContainsString('<h2>Programação</h2>', $post['corpo']);

        self::assertNull($posts['formatura-2026']['capa']);
        self::assertTrue($posts['formatura-2026']['destaque']);
        self::assertSame('Boas-vindas 2026', $posts['boas-vindas']['seo_titulo']);
    }

    public function testPreviewPostReadsAnyStatus(): void
    {
        $reader = new DatabaseContentReader(PanelContentDatabase::create(), 'https://m');

        self::assertSame('rascunho-secreto', $reader->previewPost(4)['slug']);
        self::assertSame('rascunho', $reader->previewPost(4)['status']);
        self::assertNull($reader->previewPost(999));
    }
}
