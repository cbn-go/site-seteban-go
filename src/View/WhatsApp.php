<?php

declare(strict_types=1);

namespace Seteban\View;

/**
 * Links do WhatsApp da secretaria com mensagem pronta, para a conversa já
 * começar dizendo de onde a pessoa veio e o que ela procura.
 */
final class WhatsApp
{
    public const DEFAULT_MESSAGE = 'Olá! Vim pelo site do SETEBAN-GO e gostaria de mais informações.';

    public static function url(string $phone, ?string $message = null): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            $digits = '5562981631570';
        }
        // Telefone sem DDI (ex.: "(62) 98163-1570") recebe o 55 do Brasil.
        if (strlen($digits) <= 11) {
            $digits = '55' . $digits;
        }

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message ?? self::DEFAULT_MESSAGE);
    }

    public static function aboutCourse(string $courseName): string
    {
        return "Olá! Vim pelo site do SETEBAN-GO e gostaria de mais informações sobre o curso {$courseName}.";
    }

    public static function aboutUnit(string $unitName): string
    {
        return "Olá! Vim pelo site do SETEBAN-GO e gostaria de mais informações sobre a unidade {$unitName}.";
    }

    public const ENROLLMENT_MESSAGE = 'Olá! Vim pelo site do SETEBAN-GO e tenho uma dúvida sobre a matrícula.';
}
