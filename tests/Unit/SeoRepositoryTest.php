<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Seteban\Content\SeoRepository;

final class SeoRepositoryTest extends TestCase
{
    private string $projectRoot;

    protected function setUp(): void
    {
        $this->projectRoot = dirname(__DIR__, 2);
    }

    public function testLoadsSiteConfig(): void
    {
        $repo = new SeoRepository($this->projectRoot);
        $config = $repo->siteConfig();

        self::assertSame('SETEBAN-GO', $config['site_name']);
        self::assertSame('pt_BR', $config['locale']);
        self::assertSame('/brand/share/seteban-go-share.png', $config['imagem_compartilhamento']['url']);
    }

    public function testResolvesHomeMetadata(): void
    {
        $repo = new SeoRepository($this->projectRoot);
        $page = $repo->pageForRoute('/');

        self::assertNotNull($page);
        self::assertSame('Seminário Teológico Batista Nacional em Goiás | SETEBAN-GO', $page['full_title']);
        self::assertSame('website', $page['og_type']);
        self::assertSame(1200, $page['og_image_width']);
        self::assertSame(630, $page['og_image_height']);
        self::assertStringEndsWith('/brand/share/seteban-go-share.png', $page['og_image']);
    }

    public function testResolvesMarkdownBackedRouteFromFrontMatter(): void
    {
        $repo = new SeoRepository($this->projectRoot);
        $seminario = $repo->pageForRoute('/o-seminario');
        $curso = $repo->pageForRoute('/cursos/bacharel-livre-em-teologia');

        self::assertNotNull($seminario);
        self::assertSame('O Seminário | SETEBAN-GO', $seminario['full_title']);
        self::assertNotEmpty($seminario['description']);
        self::assertLessThanOrEqual(155, mb_strlen($seminario['description']));

        self::assertNotNull($curso);
        self::assertSame('Bacharel Livre em Teologia | SETEBAN-GO', $curso['full_title']);
        self::assertLessThanOrEqual(155, mb_strlen($curso['description']));
    }

    public function testReturnsNullForUnknownRoute(): void
    {
        $repo = new SeoRepository($this->projectRoot);

        self::assertNull($repo->pageForRoute('/rota-desconhecida'));
        self::assertSame([], $repo->jsonLdForRoute('/rota-desconhecida'));
    }

    public function testLoadsJsonLdBlocksPerRoute(): void
    {
        $repo = new SeoRepository($this->projectRoot);

        $homeBlocks = $repo->jsonLdForRoute('/');
        self::assertSame(['WebSite', 'EducationalOrganization'], array_column($homeBlocks, '@type'));

        $courseBlocks = $repo->jsonLdForRoute('/cursos/bacharel-livre-em-teologia');
        self::assertSame(['BreadcrumbList', 'Course'], array_column($courseBlocks, '@type'));

        $unitsBlocks = $repo->jsonLdForRoute('/o-seminario/unidades');
        self::assertSame(['BreadcrumbList', 'EducationalOrganization'], array_column($unitsBlocks, '@type'));

        $seminarioBlocks = $repo->jsonLdForRoute('/o-seminario');
        self::assertSame(['BreadcrumbList'], array_column($seminarioBlocks, '@type'));
    }
}
