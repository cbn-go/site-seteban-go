<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Seteban\Mail\EmailMessage;
use Seteban\Mail\LogMailerTransport;

final class LogMailerTransportTest extends TestCase
{
    private string $logPath;

    protected function setUp(): void
    {
        $this->logPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'seteban-mail-log-' . bin2hex(random_bytes(4)) . '.log';
    }

    protected function tearDown(): void
    {
        if (is_file($this->logPath)) {
            unlink($this->logPath);
        }
    }

    public function testAppendsFormattedEmailEntryToLogFile(): void
    {
        $transport = new LogMailerTransport($this->logPath);
        $transport->send(new EmailMessage(
            toEmail: 'secretaria@setebango.com.br',
            toName: 'Secretaria SETEBAN-GO',
            subject: 'Nova pré-inscrição',
            htmlBody: '<p>Teste</p>',
            textBody: 'Corpo em texto plano',
        ));

        self::assertFileExists($this->logPath);
        $content = file_get_contents($this->logPath);
        self::assertIsString($content);
        self::assertStringContainsString('secretaria@setebango.com.br', $content);
        self::assertStringContainsString('Nova pré-inscrição', $content);
        self::assertStringContainsString('Corpo em texto plano', $content);
    }
}
