<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Seteban\View\Navigation;

final class NavigationTest extends TestCase
{
    public function testPrimaryItemsMatchApprovedSitemapNavigation(): void
    {
        $items = Navigation::primaryItems();
        $labels = array_column($items, 'label');
        $hrefs = array_column($items, 'href');

        self::assertSame(['Início', 'O Seminário', 'Cursos', 'Matrículas', 'Notícias', 'Contato'], $labels);
        self::assertSame(['/', '/o-seminario', '/cursos', '/matriculas', '/noticias', '/contato'], $hrefs);
    }

    public function testIsActiveMatchesExactAndSubroutesWithoutFalsePositives(): void
    {
        self::assertTrue(Navigation::isActive('/', '/'));
        self::assertFalse(Navigation::isActive('/cursos', '/'));
        self::assertFalse(Navigation::isActive('/o-seminario', '/'));

        self::assertTrue(Navigation::isActive('/o-seminario', '/o-seminario'));
        self::assertTrue(Navigation::isActive('/o-seminario/historia', '/o-seminario'));
        self::assertTrue(Navigation::isActive('/o-seminario/unidades', '/o-seminario'));
        self::assertFalse(Navigation::isActive('/o-seminario-outro', '/o-seminario'));

        self::assertTrue(Navigation::isActive('/cursos/bacharel-livre-em-teologia', '/cursos'));
        self::assertFalse(Navigation::isActive('/cursos-livres', '/cursos'));

        self::assertTrue(Navigation::isActive('/noticias/aula-inaugural-2026', '/noticias'));
        self::assertFalse(Navigation::isActive('/rota-inexistente', '/contato'));
    }
}
