<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Seteban\Content\CourseRepository;

final class CourseRepositoryTest extends TestCase
{
    private CourseRepository $repo;

    protected function setUp(): void
    {
        $this->repo = new CourseRepository(dirname(__DIR__, 2));
    }

    public function testLoadsAllCoursesAndFindsBySlug(): void
    {
        $all = $this->repo->all();
        self::assertCount(2, $all);

        $course = $this->repo->bySlug('bacharel-livre-em-teologia');
        self::assertNotNull($course);
        self::assertSame('Bacharel Livre em Teologia', $course['nome']);
        self::assertSame(36, $course['total_disciplinas']);
        self::assertCount(37, $course['disciplinas']);
        self::assertSame(['sede'], $course['unidades']);

        $basica = $this->repo->bySlug('teologia-basica');
        self::assertNotNull($basica);
        self::assertSame('Teologia Básica', $basica['nome']);
        self::assertFalse($basica['pagina']);
        self::assertSame(['renovo', 'filadelfia'], $basica['unidades']);

        self::assertNull($this->repo->bySlug('curso-inexistente'));
    }

    public function testListsModalitiesAndFiltersCaseInsensitively(): void
    {
        self::assertSame(['Presencial', 'EAD'], $this->repo->modalities());
        self::assertCount(2, $this->repo->filterByModality(null));
        self::assertCount(2, $this->repo->filterByModality(''));
        self::assertCount(2, $this->repo->filterByModality('todas'));
        self::assertCount(2, $this->repo->filterByModality('presencial'));
        self::assertCount(2, $this->repo->filterByModality('Presencial'));
        self::assertCount(1, $this->repo->filterByModality('ead'));
        self::assertSame('bacharel-livre-em-teologia', $this->repo->filterByModality('ead')[0]['slug']);
    }

    public function testGroupsCurriculumProvisionallyWhenSemestersAreNull(): void
    {
        $course = $this->repo->bySlug('bacharel-livre-em-teologia');
        self::assertNotNull($course);

        $grouped = $this->repo->curriculumGroups($course);

        self::assertTrue($grouped['provisional_grouping']);
        self::assertCount(4, $grouped['groups']);
        self::assertSame('Disciplinas 1 a 12', $grouped['groups'][0]['title']);
        self::assertCount(12, $grouped['groups'][0]['items']);
        self::assertSame('Disciplinas 13 a 24', $grouped['groups'][1]['title']);
        self::assertCount(12, $grouped['groups'][1]['items']);
        self::assertSame('Disciplinas 25 a 36', $grouped['groups'][2]['title']);
        self::assertCount(12, $grouped['groups'][2]['items']);
        self::assertSame('Conclusão', $grouped['groups'][3]['title']);
        self::assertCount(1, $grouped['groups'][3]['items']);
        self::assertSame('Projeto Final', $grouped['groups'][3]['items'][0]['nome']);
    }

    public function testGroupsCurriculumByOfficialSemesterWhenSemestersExist(): void
    {
        $syntheticCourse = [
            'disciplinas' => [
                ['ordem' => 1, 'nome' => 'Disc A', 'tipo' => 'disciplina', 'semestre' => 1],
                ['ordem' => 2, 'nome' => 'Disc B', 'tipo' => 'disciplina', 'semestre' => 2],
                ['ordem' => 3, 'nome' => 'Disc C', 'tipo' => 'disciplina', 'semestre' => 1],
                ['ordem' => 4, 'nome' => 'Projeto Final', 'tipo' => 'projeto-final', 'semestre' => null],
            ],
        ];

        $grouped = $this->repo->curriculumGroups($syntheticCourse);

        self::assertFalse($grouped['provisional_grouping']);
        self::assertSame(['1º semestre', '2º semestre', 'Conclusão'], array_column($grouped['groups'], 'title'));
        self::assertCount(2, $grouped['groups'][0]['items']);
        self::assertCount(1, $grouped['groups'][1]['items']);
        self::assertCount(1, $grouped['groups'][2]['items']);
    }
}
