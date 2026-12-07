<?php

declare(strict_types=1);

namespace Seteban\Content;

use RuntimeException;

final class CourseRepository
{
    /** @var list<array<string, mixed>>|null */
    private ?array $coursesCache = null;

    public function __construct(
        private readonly string $projectRoot,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        if ($this->coursesCache !== null) {
            return $this->coursesCache;
        }

        $path = rtrim($this->projectRoot, '/\\')
            . DIRECTORY_SEPARATOR . 'content'
            . DIRECTORY_SEPARATOR . 'dados'
            . DIRECTORY_SEPARATOR . 'cursos.json';

        if (!is_file($path)) {
            throw new RuntimeException("Arquivo de cursos não encontrado: {$path}");
        }

        $raw = file_get_contents($path);
        if ($raw === false) {
            throw new RuntimeException("Não foi possível ler o arquivo de cursos: {$path}");
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || !isset($decoded['cursos']) || !is_array($decoded['cursos'])) {
            throw new RuntimeException("JSON de cursos inválido em {$path}");
        }

        $this->coursesCache = array_values($decoded['cursos']);

        return $this->coursesCache;
    }

    /** @return array<string, mixed>|null */
    public function bySlug(string $slug): ?array
    {
        foreach ($this->all() as $course) {
            if (($course['slug'] ?? null) === $slug) {
                return $course;
            }
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    public function filterByModality(?string $modality): array
    {
        $normalized = mb_strtolower(trim((string) $modality));
        if ($normalized === '' || $normalized === 'todas') {
            return $this->all();
        }

        return array_values(array_filter(
            $this->all(),
            static fn (array $course): bool => mb_strtolower((string) ($course['modalidade'] ?? '')) === $normalized
        ));
    }

    /** @return list<string> */
    public function modalities(): array
    {
        $seen = [];
        $result = [];

        foreach ($this->all() as $course) {
            $mod = trim((string) ($course['modalidade'] ?? ''));
            $key = mb_strtolower($mod);
            if ($mod !== '' && !isset($seen[$key])) {
                $seen[$key] = true;
                $result[] = $mod;
            }
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $course
     * @return array{
     *   provisional_grouping: bool,
     *   groups: list<array{title: string, items: list<array<string, mixed>>}>
     * }
     */
    public function curriculumGroups(array $course): array
    {
        $items = isset($course['disciplinas']) && is_array($course['disciplinas'])
            ? array_values($course['disciplinas'])
            : [];

        $regular = [];
        $conclusion = [];
        $hasSemesters = false;

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            if (($item['tipo'] ?? 'disciplina') === 'projeto-final') {
                $conclusion[] = $item;
                continue;
            }
            if (isset($item['semestre']) && $item['semestre'] !== null && $item['semestre'] !== '') {
                $hasSemesters = true;
            }
            $regular[] = $item;
        }

        $groups = [];

        if ($hasSemesters) {
            /** @var array<int|string, list<array<string, mixed>>> $bySemester */
            $bySemester = [];
            foreach ($regular as $item) {
                $sem = $item['semestre'] ?? 0;
                $bySemester[$sem][] = $item;
            }
            ksort($bySemester);

            foreach ($bySemester as $sem => $semItems) {
                $title = is_numeric($sem) && (int) $sem > 0
                    ? ((int) $sem) . 'º semestre'
                    : (string) $sem;
                $groups[] = [
                    'title' => $title,
                    'items' => $semItems,
                ];
            }
        } else {
            $chunkSize = 12;
            $chunks = array_chunk($regular, $chunkSize);
            foreach ($chunks as $chunk) {
                $first = (int) ($chunk[0]['ordem'] ?? 1);
                $last = (int) ($chunk[count($chunk) - 1]['ordem'] ?? ($first + count($chunk) - 1));
                $groups[] = [
                    'title' => "Disciplinas {$first} a {$last}",
                    'items' => $chunk,
                ];
            }
        }

        if ($conclusion !== []) {
            $groups[] = [
                'title' => 'Conclusão',
                'items' => $conclusion,
            ];
        }

        return [
            'provisional_grouping' => !$hasSemesters,
            'groups' => $groups,
        ];
    }
}
