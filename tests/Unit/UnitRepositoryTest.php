<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Seteban\Content\UnitRepository;

final class UnitRepositoryTest extends TestCase
{
    private UnitRepository $repo;

    protected function setUp(): void
    {
        $this->repo = new UnitRepository(dirname(__DIR__, 2));
    }

    public function testLoadsAllUnitsFromDataFile(): void
    {
        $units = $this->repo->all();

        self::assertCount(5, $units);
        self::assertSame('sede', $units[0]['slug']);
    }

    public function testReturnsHeadquartersWithAddressAndHours(): void
    {
        $sede = $this->repo->headquarters();

        self::assertNotNull($sede);
        self::assertSame('sede', $sede['slug']);
        self::assertSame('Goiânia', $sede['cidade']);
        self::assertSame('Av. Independência, nº 4565', $sede['endereco']);
        self::assertSame('Segunda, terça e quinta, 19h–22h', $sede['contatos']['atendimento']);
    }

    public function testFindsUnitBySlugAndReturnsNullWhenUnknown(): void
    {
        $anapolis = $this->repo->bySlug('anapolis');

        self::assertNotNull($anapolis);
        self::assertSame('Anápolis', $anapolis['cidade']);
        self::assertSame('Av. Presidente Kennedy, nº 39', $anapolis['endereco']);
        self::assertNull($this->repo->bySlug('unidade-inexistente'));
    }

    public function testReturnsOnlyExtensions(): void
    {
        $extensions = $this->repo->extensions();

        self::assertCount(4, $extensions);
        foreach ($extensions as $ext) {
            self::assertSame('extensao', $ext['tipo']);
        }
    }

    public function testFormatsScheduleForUnitsWithAndWithoutClasses(): void
    {
        $sede = $this->repo->headquarters();
        $renovo = $this->repo->bySlug('renovo');
        $anapolis = $this->repo->bySlug('anapolis');

        self::assertNotNull($sede);
        self::assertNotNull($renovo);
        self::assertNotNull($anapolis);

        $sedeSchedule = UnitRepository::formatSchedule($sede);
        self::assertNotNull($sedeSchedule);
        self::assertStringContainsString('Segunda, terça e quinta', $sedeSchedule);
        self::assertStringContainsString('19h30–20h50', $sedeSchedule);
        self::assertStringContainsString('21h00–22h20', $sedeSchedule);

        $renovoSchedule = UnitRepository::formatSchedule($renovo);
        self::assertNotNull($renovoSchedule);
        self::assertStringContainsString('Sexta', $renovoSchedule);
        self::assertStringContainsString('19h30–21h45', $renovoSchedule);
        self::assertStringContainsString('Sábado', $renovoSchedule);
        self::assertStringContainsString('14h00–20h00', $renovoSchedule);

        self::assertNull(UnitRepository::formatSchedule($anapolis));
    }
}
