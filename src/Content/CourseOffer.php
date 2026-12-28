<?php

declare(strict_types=1);

namespace Seteban\Content;

/**
 * Oferta usada no formulário e no catálogo.
 * O Bacharel tem Presencial na Sede e EAD sem polo; a Teologia Básica é
 * presencial só nas extensões e não tem página de grade.
 */
final class CourseOffer
{
    public const BACHAREL = 'bacharel-livre-em-teologia';

    public const TEOLOGIA_BASICA = 'teologia-basica';

    /** @param array<string, mixed> $course */
    public static function hasPage(array $course): bool
    {
        if (array_key_exists('pagina', $course)) {
            return (bool) $course['pagina'];
        }

        return (string) ($course['slug'] ?? '') !== self::TEOLOGIA_BASICA;
    }

    /**
     * @param array<string, mixed> $course
     * @return list<string>
     */
    public static function modalities(array $course): array
    {
        if ((string) ($course['slug'] ?? '') === self::BACHAREL) {
            return ['Presencial', 'EAD'];
        }

        $modality = trim((string) ($course['modalidade'] ?? 'Presencial'));

        return [$modality !== '' ? $modality : 'Presencial'];
    }

    public static function offersModality(array $course, string $modality): bool
    {
        foreach (self::modalities($course) as $offered) {
            if (strcasecmp($offered, $modality) === 0) {
                return true;
            }
        }

        return false;
    }

    public static function requiresUnit(string $modality): bool
    {
        return strcasecmp($modality, 'EAD') !== 0;
    }

    /** @param array<string, mixed> $course */
    public static function catalogSubjectCount(array $course): int
    {
        $count = (int) ($course['total_disciplinas'] ?? 0);
        if ($count === 0 && (string) ($course['slug'] ?? '') === self::TEOLOGIA_BASICA) {
            return 12;
        }

        return $count;
    }

    /**
     * @param array<string, mixed> $course
     * @return list<string>
     */
    public static function unitSlugs(array $course): array
    {
        $units = [];
        foreach ($course['unidades'] ?? [] as $slug) {
            if (is_string($slug) && $slug !== '') {
                $units[] = $slug;
            }
        }

        $courseSlug = (string) ($course['slug'] ?? '');
        if ($courseSlug === self::BACHAREL) {
            return in_array('sede', $units, true) ? ['sede'] : [];
        }
        if ($courseSlug === self::TEOLOGIA_BASICA) {
            return array_values(array_filter($units, static fn (string $slug): bool => $slug !== 'sede'));
        }

        return array_values($units);
    }

    /** @param array<string, mixed> $course */
    public static function allowsUnit(array $course, string $modality, string $unitSlug): bool
    {
        if (!self::requiresUnit($modality)) {
            return $unitSlug === '';
        }

        return $unitSlug !== '' && in_array($unitSlug, self::unitSlugs($course), true);
    }
}
