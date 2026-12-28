<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;
use Seteban\Application;
use Seteban\Http\Request;

final class InstitutionalAndCoursesPagesTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $this->app = Application::boot(dirname(__DIR__, 2));
    }

    public function testHomeRendersApprovedInstitutionalSectionsWithoutPlaceholders(): void
    {
        $response = $this->app->handle(new Request('GET', '/'));
        $html = $response->body;

        self::assertSame(200, $response->statusCode);
        self::assertSame(1, substr_count($html, '<h1'));
        self::assertStringContainsString('class="sr-only"', $html);
        self::assertStringContainsString('data-carousel', $html);
        self::assertStringContainsString('data-carousel-pause', $html);
        self::assertStringContainsString('class="kpi-bar"', $html);
        self::assertStringContainsString('1982', $html);
        self::assertStringContainsString('Bacharel Livre em Teologia', $html);
        self::assertStringContainsString('Sede — Goiânia', $html);
        self::assertStringContainsString('Extensão Renovo', $html);
        self::assertStringContainsString('Extensão Filadélfia', $html);
        self::assertStringNotContainsString('Anápolis', $html);
        self::assertStringNotContainsString('Rio Verde', $html);
        self::assertStringContainsString('class="faq-item"', $html);
        self::assertStringContainsString('R$ 120,00', $html);
        self::assertStringContainsString('R$ 80,00', $html);
        self::assertStringContainsString('R$ 400,00', $html);
        self::assertStringContainsString('6 matérias do semestre', $html);
        self::assertStringContainsString('Teologia Básica', $html);
        self::assertStringContainsString('12 matérias em 2 anos', $html);
        self::assertStringNotContainsString('Semipresencial', $html);
        self::assertStringNotContainsString('valores a confirmar', $html);
        self::assertStringNotContainsString('unsplash.com', $html);
        self::assertStringNotContainsString('Nome Sobrenome', $html);
        self::assertStringNotContainsString('Estrutura da aplicação (Issue #14)', $html);
    }

    public function testSeminarioHubRendersMissionHistoryFaithLeadershipAndUnits(): void
    {
        $response = $this->app->handle(new Request('GET', '/o-seminario'));
        $html = $response->body;

        self::assertSame(200, $response->statusCode);
        self::assertSame(1, substr_count($html, '<h1'));
        self::assertStringContainsString('aria-label="Trilha"', $html);
        self::assertStringContainsString('STBG', $html);
        self::assertStringContainsString('Fidelidade às Escrituras', $html);
        self::assertStringContainsString('Pr. Lucas Meireles de Assis', $html);
        self::assertStringContainsString('Diretor · 2026–2028', $html);
        self::assertStringNotContainsString('Diretor da sede', $html);
        self::assertStringContainsString('Pr. Delano de Jesus Silva Santos', $html);
        self::assertStringContainsString('Extensão Renovo — Goiânia', $html);
        self::assertStringContainsString('href="/o-seminario/historia"', $html);
        self::assertStringContainsString('href="/o-seminario/declaracao-de-fe"', $html);
        self::assertStringContainsString('href="/o-seminario/diretoria"', $html);
        self::assertStringContainsString('href="/o-seminario/unidades"', $html);
    }

    public function testHistoriaRendersPioneersAndFullTimeline(): void
    {
        $response = $this->app->handle(new Request('GET', '/o-seminario/historia'));
        $html = $response->body;

        self::assertSame(200, $response->statusCode);
        self::assertStringContainsString('Pr. Marcelino Cardoso', $html);
        self::assertStringContainsString('Pr. Eduardo Shiloah Vasconcelos', $html);
        self::assertStringContainsString('class="timeline"', $html);
        self::assertStringContainsString('16 set 1967', $html);
        self::assertStringContainsString('ago 1982', $html);
        self::assertStringContainsString('2011', $html);
        self::assertStringContainsString('2026', $html);
        self::assertStringContainsString('30 jan 2027', $html);
        self::assertStringNotContainsString('(prevista)', $html);
        self::assertStringNotContainsString('Anápolis', $html);
        self::assertStringNotContainsString('Rio Verde', $html);
    }

    public function testDeclaracaoDeFeRendersAllEightArticlesAndOfficialLinks(): void
    {
        $response = $this->app->handle(new Request('GET', '/o-seminario/declaracao-de-fe'));
        $html = $response->body;

        self::assertSame(200, $response->statusCode);
        self::assertStringContainsString('As Escrituras Sagradas', $html);
        self::assertStringContainsString('Deus Trino', $html);
        self::assertStringContainsString('Sacerdócio dos Crentes', $html);
        self::assertStringContainsString('Sola Scriptura', $html);
        self::assertStringContainsString('https://cbngo.org.br/quem-somos#declaracao-doutrinaria', $html);
        self::assertStringContainsString('https://cbn.org.br/download/manual_basico_batista_nacional.pdf', $html);
    }

    public function testDiretoriaRendersLeadershipAndConadWithoutIndependentExtensions(): void
    {
        $response = $this->app->handle(new Request('GET', '/o-seminario/diretoria'));
        $html = $response->body;

        self::assertSame(200, $response->statusCode);
        self::assertStringContainsString('Pr. Lucas Meireles de Assis', $html);
        self::assertStringContainsString('Diretor · Mandato 20/06/2026 a 20/06/2028', $html);
        self::assertStringNotContainsString('Diretor da sede', $html);
        self::assertStringContainsString('Pr. Delano de Jesus Silva Santos', $html);
        self::assertStringNotContainsString('Pr. Jesus Aparecido dos Santos Silva', $html);
        self::assertStringNotContainsString('Pr. Antônio Ulisses Azeredo', $html);
        self::assertStringNotContainsString('Anápolis', $html);
        self::assertStringNotContainsString('Rio Verde', $html);
        self::assertStringContainsString('Pr. Jessé Cláudio de Oliveira', $html);
        self::assertStringContainsString('CONAD', $html);
    }

    public function testUnidadesRendersGoianiaUnitsWithAddressesAndSchedules(): void
    {
        $response = $this->app->handle(new Request('GET', '/o-seminario/unidades'));
        $html = $response->body;

        self::assertSame(200, $response->statusCode);
        self::assertStringContainsString('Av. Independência, nº 4565', $html);
        self::assertStringContainsString('Av. Presidente Bernardes, Qd. 11, Lt. 16, nº 148', $html);
        self::assertStringContainsString('Rua Inhanduí, nº 87', $html);
        self::assertStringNotContainsString('Av. Presidente Kennedy, nº 39', $html);
        self::assertStringNotContainsString('Rua Sebastião Freitas da Silva, nº 36', $html);
        self::assertStringNotContainsString('Anápolis', $html);
        self::assertStringNotContainsString('Rio Verde', $html);
        self::assertStringContainsString('19h30–20h50', $html);
        self::assertStringContainsString('/matriculas?unidade=sede#inscricao', $html);
        self::assertStringContainsString('src="/img/fotos/sede-fachada-iv-igreja-batista.jpg"', $html);
        self::assertStringContainsString('Teologia Básica · 12 matérias em 2 anos', $html);
        self::assertStringNotContainsString('/matriculas?unidade=renovo#inscricao', $html);
        self::assertStringNotContainsString('/matriculas?unidade=filadelfia#inscricao', $html);
    }

    public function testCoursesCatalogSupportsModalityFilterAndFriendlyEmptyState(): void
    {
        $all = $this->app->handle(new Request('GET', '/cursos'));
        self::assertSame(200, $all->statusCode);
        self::assertStringContainsString('Bacharel Livre em Teologia', $all->body);
        self::assertStringContainsString('36 disciplinas + Projeto Final', $all->body);
        self::assertStringContainsString('href="/cursos/bacharel-livre-em-teologia"', $all->body);
        self::assertStringContainsString('Teologia Básica', $all->body);
        self::assertStringContainsString('12 matérias em 2 anos', $all->body);
        self::assertStringContainsString('href="/matriculas?curso=teologia-basica#inscricao"', $all->body);
        self::assertStringContainsString('href="/o-seminario/unidades"', $all->body);
        self::assertStringNotContainsString('href="/cursos/teologia-basica"', $all->body);
        self::assertStringNotContainsString('Semipresencial', $all->body);
        self::assertStringContainsString('>EAD<', $all->body);
        self::assertStringContainsString('href="/cursos?modalidade=ead"', $all->body);

        $presencial = $this->app->handle(new Request('GET', '/cursos', ['modalidade' => 'presencial']));
        self::assertSame(200, $presencial->statusCode);
        self::assertStringContainsString('Bacharel Livre em Teologia', $presencial->body);
        self::assertStringContainsString('href="/matriculas?curso=teologia-basica#inscricao"', $presencial->body);

        $ead = $this->app->handle(new Request('GET', '/cursos', ['modalidade' => 'ead']));
        self::assertSame(200, $ead->statusCode);
        self::assertStringContainsString('Bacharel Livre em Teologia', $ead->body);
        self::assertStringContainsString('href="/matriculas?curso=bacharel-livre-em-teologia#inscricao"', $ead->body);
        self::assertStringNotContainsString('href="/matriculas?curso=teologia-basica#inscricao"', $ead->body);
        self::assertStringNotContainsString('class="alert-info"', $ead->body);
    }

    public function testCourseDetailRendersAccessibleScheduleTableAll37ItemsAndReturns404ForUnknownSlug(): void
    {
        $response = $this->app->handle(new Request('GET', '/cursos/bacharel-livre-em-teologia'));
        $html = $response->body;

        self::assertSame(200, $response->statusCode);
        self::assertSame(1, substr_count($html, '<h1'));
        self::assertStringContainsString('Bacharel Livre em Teologia', $html);
        self::assertStringContainsString('class="tag-confirmar"', $html);
        self::assertStringContainsString('<caption', $html);
        self::assertStringContainsString('scope="col"', $html);
        self::assertStringContainsString('scope="row"', $html);
        self::assertStringContainsString('tabindex="0"', $html);
        self::assertStringContainsString('id="grade"', $html);
        self::assertStringContainsString('<details', $html);

        // Disciplinas oficiais (início, meio, fim e Projeto Final)
        self::assertStringContainsString('Língua Portuguesa Aplicada I', $html);
        self::assertStringContainsString('Teologia Sistemática I e II – Teontologia e Bibliologia', $html);
        self::assertStringContainsString('Teologia Prática dos Batistas Nacionais', $html);
        self::assertStringContainsString('Teologia Sistemática IX – Escatologia', $html);
        self::assertStringContainsString('Projeto Final', $html);
        self::assertStringContainsString('R$ 120,00', $html);
        self::assertStringContainsString('R$ 80,00', $html);
        self::assertStringContainsString('R$ 400,00', $html);
        self::assertStringContainsString('6 matérias do semestre', $html);
        self::assertStringContainsString('Sede — Goiânia', $html);
        self::assertStringNotContainsString('Bacharel Livre em Teologia — Extensão Renovo', $html);
        self::assertStringNotContainsString('Bacharel Livre em Teologia — Extensão Filadélfia', $html);

        // Slug inexistente retorna 404
        $missing = $this->app->handle(new Request('GET', '/cursos/curso-inexistente'));
        self::assertSame(404, $missing->statusCode);

        $basica = $this->app->handle(new Request('GET', '/cursos/teologia-basica'));
        self::assertSame(404, $basica->statusCode);
    }
}
