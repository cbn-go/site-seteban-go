<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Seteban\Mail\EnrollmentEmailBuilder;

final class EnrollmentEmailBuilderTest extends TestCase
{
    public function testBuildsEscapedSecretariaAndCandidateEmails(): void
    {
        $builder = new EnrollmentEmailBuilder();
        $data = [
            'nome' => 'Carlos <script>alert(1)</script> Souza',
            'email' => 'carlos@igreja.org.br',
            'whatsapp' => '(62) 98163-1570',
            'whatsapp_digits' => '62981631570',
            'cidade_uf' => 'Anápolis/GO',
            'igreja' => 'IBN Maracanã',
            'pastor' => 'Pr. Jesus',
            'curso' => 'bacharel-livre-em-teologia',
            'modalidade' => 'Presencial',
            'unidade' => 'anapolis',
            'observacoes' => 'Prefiro estudar à noite.',
        ];

        $secretaria = $builder->forSecretaria(
            secretariaEmail: 'secretaria@setebango.com.br',
            data: $data,
            courseName: 'Bacharel Livre em Teologia',
            unitName: 'Extensão Anápolis',
        );

        self::assertSame('secretaria@setebango.com.br', $secretaria->toEmail);
        self::assertSame('carlos@igreja.org.br', $secretaria->replyToEmail);
        self::assertStringNotContainsString('<script>', $secretaria->htmlBody);
        self::assertStringContainsString('&lt;script&gt;', $secretaria->htmlBody);
        self::assertStringContainsString('Bacharel Livre em Teologia', $secretaria->htmlBody);
        self::assertStringContainsString('Extensão Anápolis', $secretaria->htmlBody);
        self::assertStringContainsString('https://wa.me/5562981631570', $secretaria->htmlBody);

        $candidate = $builder->forCandidate(
            data: $data,
            courseName: 'Bacharel Livre em Teologia',
            unitName: 'Extensão Anápolis',
            whatsappUrl: 'https://wa.me/5562981631570?text=Ola',
            cnpj: '86.919.412/0001-45',
        );

        self::assertSame('carlos@igreja.org.br', $candidate->toEmail);
        self::assertStringNotContainsString('<script>', $candidate->htmlBody);
        self::assertStringContainsString('Bacharel Livre em Teologia', $candidate->htmlBody);
        self::assertStringContainsString('https://wa.me/5562981631570?text=Ola', $candidate->htmlBody);
        self::assertStringContainsString('86.919.412/0001-45', $candidate->htmlBody);
    }
}
