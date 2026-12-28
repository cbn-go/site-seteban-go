<?php

declare(strict_types=1);

namespace Seteban\Services;

final class WhatsAppLinkBuilder
{
    /** @param array<string, string> $enrollmentData */
    public static function forEnrollment(
        string $secretariaPhoneE164,
        array $enrollmentData,
        string $courseName,
        string $unitName,
    ): string {
        $digits = preg_replace('/\D+/', '', $secretariaPhoneE164) ?? '5562981631570';
        if ($digits === '') {
            $digits = '5562981631570';
        }

        $nome = trim((string) ($enrollmentData['nome'] ?? ''));
        $modalidade = trim((string) ($enrollmentData['modalidade'] ?? ''));
        $cidadeUf = trim((string) ($enrollmentData['cidade_uf'] ?? ''));

        $lines = [
            'Olá, secretaria do SETEBAN-GO! Acabei de enviar minha pré-inscrição pelo site.',
            'Nome: ' . $nome,
            'Curso: ' . $courseName,
        ];

        if ($modalidade !== '') {
            $lines[] = 'Modalidade: ' . $modalidade;
        }
        if ($unitName !== '') {
            $lines[] = 'Unidade: ' . $unitName;
        }
        if ($cidadeUf !== '') {
            $lines[] = 'Cidade/UF: ' . $cidadeUf;
        }

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode(implode("\n", $lines));
    }
}
