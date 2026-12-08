<?php

declare(strict_types=1);

namespace Seteban\Mail;

final class LogMailerTransport implements MailerInterface
{
    public function __construct(
        private readonly string $logFilePath,
    ) {
    }

    public function send(EmailMessage $message): void
    {
        $dir = dirname($this->logFilePath);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new MailerException("Não foi possível criar diretório de log de e-mail: {$dir}");
        }

        $entry = implode("\n", [
            str_repeat('=', 60),
            'Date: ' . date('c'),
            'To: ' . $message->toName . ' <' . $message->toEmail . '>',
            'Reply-To: ' . ($message->replyToEmail ?? '-'),
            'Subject: ' . $message->subject,
            '--- TEXT ---',
            $message->textBody,
            '',
        ]);

        if (file_put_contents($this->logFilePath, $entry, FILE_APPEND | LOCK_EX) === false) {
            throw new MailerException("Não foi possível gravar o log de e-mail em {$this->logFilePath}");
        }
    }
}
