<?php

declare(strict_types=1);

namespace Seteban\Content;

use Seteban\Content\Source\ContentSourceInterface;
use Seteban\Content\Source\FileContentSource;

final class UnitRepository
{
    private readonly ContentSourceInterface $source;

    public function __construct(
        string $projectRoot,
        ?ContentSourceInterface $source = null,
    ) {
        $this->source = $source ?? new FileContentSource($projectRoot);
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return $this->source->units();
    }

    /** @return array<string, mixed>|null */
    public function bySlug(string $slug): ?array
    {
        foreach ($this->all() as $unit) {
            if (($unit['slug'] ?? null) === $slug) {
                return $unit;
            }
        }

        return null;
    }

    /** @return array<string, mixed>|null */
    public function headquarters(): ?array
    {
        return $this->bySlug('sede');
    }

    /** @return list<array<string, mixed>> */
    public function extensions(): array
    {
        return array_values(array_filter(
            $this->all(),
            static fn (array $unit): bool => ($unit['tipo'] ?? null) === 'extensao'
        ));
    }

    /**
     * Formata o array estruturado `aulas` de uma unidade em resumo legível.
     *
     * @param array<string, mixed> $unit
     */
    public static function formatSchedule(array $unit): ?string
    {
        $aulas = $unit['aulas'] ?? null;
        if (!is_array($aulas) || $aulas === []) {
            return null;
        }

        $dayNames = [
            'seg' => 'segunda',
            'ter' => 'terça',
            'qua' => 'quarta',
            'qui' => 'quinta',
            'sex' => 'sexta',
            'sab' => 'sábado',
            'dom' => 'domingo',
        ];

        /** @var array<string, list<string>> $grouped */
        $grouped = [];
        foreach ($aulas as $slot) {
            if (!is_array($slot) || empty($slot['dias']) || !is_array($slot['dias'])) {
                continue;
            }
            $days = array_map(
                static fn (string $d): string => $dayNames[$d] ?? $d,
                $slot['dias']
            );
            $dayLabel = count($days) > 1
                ? implode(', ', array_slice($days, 0, -1)) . ' e ' . end($days)
                : $days[0];
            $dayLabel = mb_strtoupper(mb_substr($dayLabel, 0, 1)) . mb_substr($dayLabel, 1);

            $start = str_replace(':', 'h', (string) ($slot['inicio'] ?? ''));
            $end = str_replace(':', 'h', (string) ($slot['fim'] ?? ''));
            $grouped[$dayLabel][] = "{$start}–{$end}";
        }

        if ($grouped === []) {
            return null;
        }

        $parts = [];
        foreach ($grouped as $dayLabel => $ranges) {
            $timeText = count($ranges) > 1
                ? implode(', ', array_slice($ranges, 0, -1)) . ' e ' . end($ranges)
                : $ranges[0];
            $parts[] = "{$dayLabel} · {$timeText}";
        }

        return implode(' | ', $parts);
    }
}
