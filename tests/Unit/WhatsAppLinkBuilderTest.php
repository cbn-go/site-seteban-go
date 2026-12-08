<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Seteban\Services\WhatsAppLinkBuilder;

final class WhatsAppLinkBuilderTest extends TestCase
{
    public function testBuildsEncodedWhatsAppUrlWithCandidateCourseModalityAndUnit(): void
    {
        $url = WhatsAppLinkBuilder::forEnrollment(
            secretariaPhoneE164: '+5562981631570',
            enrollmentData: [
                'nome' => 'Ana Paula Mendes',
                'cidade_uf' => 'Goiânia/GO',
                'modalidade' => 'Presencial',
            ],
            courseName: 'Bacharel Livre em Teologia',
            unitName: 'Sede — Goiânia',
        );

        self::assertStringStartsWith('https://wa.me/5562981631570?text=', $url);

        $query = parse_url($url, PHP_URL_QUERY);
        self::assertIsString($query);
        parse_str($query, $params);
        $text = (string) ($params['text'] ?? '');

        self::assertStringContainsString('Ana Paula Mendes', $text);
        self::assertStringContainsString('Bacharel Livre em Teologia', $text);
        self::assertStringContainsString('Presencial', $text);
        self::assertStringContainsString('Sede — Goiânia', $text);
        self::assertStringContainsString('Goiânia/GO', $text);
    }
}
