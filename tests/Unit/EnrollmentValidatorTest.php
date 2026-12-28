<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Seteban\Forms\EnrollmentValidator;

final class EnrollmentValidatorTest extends TestCase
{
    private EnrollmentValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new EnrollmentValidator(
            ['bacharel-livre-em-teologia'],
            ['sede', 'renovo', 'filadelfia', 'anapolis', 'rio-verde']
        );
    }

    public function testAcceptsValidEnrollmentAndNormalizesBrazilianPhone(): void
    {
        $result = $this->validator->validate([
            'nome' => '  João da Silva  ',
            'email' => 'joao@igreja.org.br',
            'whatsapp' => '+55 (62) 98163-1570',
            'cidade_uf' => 'Goiânia/GO',
            'igreja' => 'IBN Central',
            'pastor' => 'Pr. Marcos',
            'curso' => 'bacharel-livre-em-teologia',
            'modalidade' => 'Presencial',
            'unidade' => 'sede',
            'observacoes' => 'Quero começar em 2027.1',
            'lgpd' => '1',
            'website' => '',
        ]);

        self::assertTrue($result->valid);
        self::assertFalse($result->isSpam);
        self::assertSame([], $result->errors);
        self::assertSame('João da Silva', $result->data['nome']);
        self::assertSame('62981631570', $result->data['whatsapp_digits']);
        self::assertSame('(62) 98163-1570', $result->data['whatsapp']);
    }

    public function testMarksAsSpamWhenHoneypotIsFilled(): void
    {
        $result = $this->validator->validate([
            'nome' => 'Spam Bot',
            'website' => 'https://spam.example.com',
        ]);

        self::assertTrue($result->valid);
        self::assertTrue($result->isSpam);
    }

    public function testRejectsMissingRequiredFieldsInvalidPhoneEmailAndAllowlists(): void
    {
        $result = $this->validator->validate([
            'nome' => 'A',
            'email' => "invalido\r\nBcc: evil@test.com",
            'whatsapp' => '0012345',
            'cidade_uf' => '',
            'igreja' => '',
            'curso' => 'curso-falso',
            'modalidade' => 'Inexistente',
            'unidade' => 'polo-falso',
            'lgpd' => '',
            'website' => '',
        ]);

        self::assertFalse($result->valid);
        self::assertFalse($result->isSpam);
        foreach (['nome', 'email', 'whatsapp', 'cidade_uf', 'igreja', 'curso', 'modalidade', 'unidade', 'lgpd'] as $field) {
            self::assertArrayHasKey($field, $result->errors, "Esperava erro no campo {$field}");
        }
    }

    public function testRejectsSemipresencialModality(): void
    {
        $result = $this->validator->validate([
            'nome' => 'João da Silva',
            'email' => 'joao@igreja.org.br',
            'whatsapp' => '(62) 98163-1570',
            'cidade_uf' => 'Goiânia/GO',
            'igreja' => 'IBN Central',
            'curso' => 'bacharel-livre-em-teologia',
            'modalidade' => 'Semipresencial',
            'unidade' => 'sede',
            'lgpd' => '1',
            'website' => '',
        ]);

        self::assertFalse($result->valid);
        self::assertArrayHasKey('modalidade', $result->errors);
    }

    public function testAcceptsEadWithoutUnit(): void
    {
        $result = $this->validator->validate([
            'nome' => 'João da Silva',
            'email' => 'joao@igreja.org.br',
            'whatsapp' => '(62) 98163-1570',
            'cidade_uf' => 'Goiânia/GO',
            'igreja' => 'IBN Central',
            'curso' => 'bacharel-livre-em-teologia',
            'modalidade' => 'EAD',
            'unidade' => 'sede',
            'lgpd' => '1',
            'website' => '',
        ]);

        self::assertTrue($result->valid);
        self::assertSame('', $result->data['unidade']);
        self::assertSame('EAD', $result->data['modalidade']);
    }
}
