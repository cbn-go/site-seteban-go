<?php

declare(strict_types=1);

namespace Seteban\Content;

/**
 * Formatações compartilhadas entre a leitura do painel, as views e o JSON-LD.
 */
final class ContentFormat
{
    public const NO_SCHEDULE_MESSAGE = 'Horário a confirmar com a secretaria';

    public const DAY_NAMES = [
        'seg' => 'segunda',
        'ter' => 'terça',
        'qua' => 'quarta',
        'qui' => 'quinta',
        'sex' => 'sexta',
        'sab' => 'sábado',
        'dom' => 'domingo',
    ];

    public const SCHEMA_DAYS = [
        'seg' => 'https://schema.org/Monday',
        'ter' => 'https://schema.org/Tuesday',
        'qua' => 'https://schema.org/Wednesday',
        'qui' => 'https://schema.org/Thursday',
        'sex' => 'https://schema.org/Friday',
        'sab' => 'https://schema.org/Saturday',
        'dom' => 'https://schema.org/Sunday',
    ];

    /** Quantidade por extenso no feminino ("unidades"), de 1 a 10; acima disso, algarismos. */
    public static function countWord(int $n): string
    {
        $words = [1 => 'uma', 'duas', 'três', 'quatro', 'cinco', 'seis', 'sete', 'oito', 'nove', 'dez'];

        return $words[$n] ?? (string) $n;
    }

    /**
     * ['a','b','c'] → "a, b e c".
     *
     * @param list<string> $items
     */
    public static function joinList(array $items): string
    {
        $items = array_values(array_filter($items, static fn (string $i): bool => $i !== ''));
        if (count($items) <= 1) {
            return $items[0] ?? '';
        }

        return implode(', ', array_slice($items, 0, -1)) . ' e ' . end($items);
    }

    /** Centavos → "R$ 1.234,56". */
    public static function brl(int $cents): string
    {
        return 'R$ ' . number_format($cents / 100, 2, ',', '.');
    }

    /** "+5562981631570" → "(62) 98163-1570". Devolve o original se não reconhecer. */
    public static function phoneFromE164(string $e164): string
    {
        $digits = preg_replace('/\D+/', '', $e164) ?? '';
        if (str_starts_with($digits, '55') && (strlen($digits) === 12 || strlen($digits) === 13)) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) === 11) {
            return sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 5), substr($digits, 7));
        }
        if (strlen($digits) === 10) {
            return sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 4), substr($digits, 6));
        }

        return $e164;
    }

    /** "19:30" → "19h30", "19:00" → "19h". */
    public static function hour(string $time): string
    {
        $time = trim($time);
        if (!preg_match('/^(\d{1,2}):(\d{2})/', $time, $m)) {
            return $time;
        }

        return ((int) $m[1]) . 'h' . ($m[2] === '00' ? '' : $m[2]);
    }

    /**
     * ['seg','ter','qui'] → "Segunda, terça e quinta".
     *
     * @param list<string> $days
     */
    public static function dayList(array $days): string
    {
        $names = array_map(static fn (string $d): string => self::DAY_NAMES[$d] ?? $d, $days);
        if ($names === []) {
            return '';
        }

        $label = count($names) > 1
            ? implode(', ', array_slice($names, 0, -1)) . ' e ' . end($names)
            : $names[0];

        return mb_strtoupper(mb_substr($label, 0, 1)) . mb_substr($label, 1);
    }
}
