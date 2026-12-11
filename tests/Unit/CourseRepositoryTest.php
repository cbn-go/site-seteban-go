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
        self::assertCount(1, $all);

        $course = $this->repo->bySlug('bacharel-livre-em-teologia');
        self::assertNotNull($course);
        self::assertSame('Bacharel Livre em Teologia', $course['nome']);
        self::assertSame(36, $course['total_disciplinas']);
        self::assertCount(37, $course['disciplinas']);

        self::assertNull($this->repo->bySlug('curso-inexistente'));
    }

    public function testListsModalitiesAndFiltersCaseInsensitively(): void
    {
        self::assertSame(['Presencial'], $this->repo->modalities());
        self::assertCount(1, $this->repo->filterByModality(null));
        self::assertCount(1, $this->repo->filterByModality(''));
        self::assertCount(1, $this->repo->filterByModality('todas'));
        self::assertCount(1, $this->repo->filterByModality('presencial'));
        self::assertCount(1, $this->repo->filterByModality('Presencial'));
        self::assertCount(0, $this->repo->filterByModality('ead'));
    }

    public function testGroupsCurriculumProvisionallyWhenSemestersAreNull(): void
    {
        $disciplinas = [];
        for ($ordem = 1; $ordem <= 36; $ordem++) {
            $disciplinas[] = ['ordem' => $ordem, 'nome' => "Disc {$ordem}", 'tipo' => 'disciplina', 'semestre' => null];
        }
        $disciplinas[] = ['ordem' => 37, 'nome' => 'Projeto Final', 'tipo' => 'projeto-final', 'semestre' => null];

        $grouped = $this->repo->curriculumGroups(['disciplinas' => $disciplinas]);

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

    public function testBacharelCurriculumFollowsMatrix20271WithSixSemesters(): void
    {
        $course = $this->repo->bySlug('bacharel-livre-em-teologia');
        self::assertNotNull($course);
        self::assertSame('6 semestres', $course['duracao']);
        self::assertSame(1152, $course['carga_horaria_total']);

        $grouped = $this->repo->curriculumGroups($course);

        self::assertFalse($grouped['provisional_grouping']);
        self::assertSame(
            ['1º semestre', '2º semestre', '3º semestre', '4º semestre', '5º semestre', '6º semestre', 'Conclusão'],
            array_column($grouped['groups'], 'title'),
        );

        $carga = 0;
        foreach (array_slice($grouped['groups'], 0, 6) as $group) {
            self::assertCount(6, $group['items']);
            foreach ($group['items'] as $item) {
                $carga += (int) $item['carga_horaria'];
            }
        }
        self::assertSame(1152, $carga);
        self::assertSame('Capelania', $grouped['groups'][0]['items'][0]['nome']);
        self::assertSame('Culto, Liturgia e Adoração', $grouped['groups'][2]['items'][0]['nome']);
        self::assertSame('Projeto Final', $grouped['groups'][6]['items'][0]['nome']);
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
