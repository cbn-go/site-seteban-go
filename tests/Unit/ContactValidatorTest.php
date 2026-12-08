<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Seteban\Forms\ContactValidator;

final class ContactValidatorTest extends TestCase
{
    public function testAcceptsValidContactMessageWithOptionalPhone(): void
    {
        $validator = new ContactValidator();
        $result = $validator->validate([
            'nome' => 'Maria Oliveira',
            'email' => 'maria@exemplo.com',
            'whatsapp' => '',
            'assunto' => 'Matrículas',
            'mensagem' => 'Gostaria de saber sobre a documentação necessária.',
            'lgpd' => '1',
            'website' => '',
        ]);

        self::assertTrue($result->valid);
        self::assertFalse($result->isSpam);
        self::assertSame('Maria Oliveira', $result->data['nome']);
        self::assertSame('', $result->data['whatsapp']);
    }

    public function testRejectsInvalidFieldsAndDetectsHoneypot(): void
    {
        $validator = new ContactValidator();

        $invalid = $validator->validate([
            'nome' => '',
            'email' => 'nao-e-email',
            'whatsapp' => '123',
            'assunto' => 'Matrículas',
            'mensagem' => 'Oi',
            'lgpd' => '',
        ]);

        self::assertFalse($invalid->valid);
        self::assertArrayHasKey('nome', $invalid->errors);
        self::assertArrayHasKey('email', $invalid->errors);
        self::assertArrayHasKey('whatsapp', $invalid->errors);
        self::assertArrayHasKey('mensagem', $invalid->errors);
        self::assertArrayHasKey('lgpd', $invalid->errors);

        $spam = $validator->validate(['website' => 'http://bot.test']);
        self::assertTrue($spam->isSpam);
    }
}
