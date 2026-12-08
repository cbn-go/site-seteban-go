<?php

declare(strict_types=1);

namespace Seteban\Mail;

use PHPMailer\PHPMailer\Exception as PhpMailerLibException;
use PHPMailer\PHPMailer\PHPMailer;

final class PhpMailerTransport implements MailerInterface
{
    /** @param array<string, mixed> $mailConfig */
    public function __construct(
        private readonly array $mailConfig,
    ) {
    }

    public function send(EmailMessage $message): void
    {
        $mailer = new PHPMailer(true);

        try {
            $mailer->isSMTP();
            $mailer->CharSet = PHPMailer::CHARSET_UTF8;
            $mailer->Host = (string) ($this->mailConfig['host'] ?? 'smtp.hostinger.com');
            $mailer->Port = (int) ($this->mailConfig['port'] ?? 465);
            $mailer->SMTPAuth = true;
            $mailer->Username = (string) ($this->mailConfig['username'] ?? '');
            $mailer->Password = (string) ($this->mailConfig['password'] ?? '');
            $mailer->Timeout = 15;

            $encryption = strtolower((string) ($this->mailConfig['encryption'] ?? 'ssl'));
            if ($encryption === 'tls' || $encryption === 'starttls') {
                $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } elseif ($encryption === 'ssl' || $encryption === 'smtps') {
                $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } else {
                $mailer->SMTPSecure = '';
                $mailer->SMTPAutoTLS = false;
            }

            $fromAddress = (string) ($this->mailConfig['from']['address'] ?? 'secretaria@setebango.com.br');
            $fromName = (string) ($this->mailConfig['from']['name'] ?? 'SETEBAN-GO');
            $mailer->setFrom($fromAddress, $fromName);

            $mailer->addAddress($message->toEmail, $message->toName);

            if ($message->replyToEmail !== null && $message->replyToEmail !== '') {
                $mailer->addReplyTo($message->replyToEmail, $message->replyToName ?? '');
            }

            $mailer->isHTML(true);
            $mailer->Subject = $message->subject;
            $mailer->Body = $message->htmlBody;
            $mailer->AltBody = $message->textBody;

            $mailer->send();
        } catch (PhpMailerLibException $e) {
            throw new MailerException('Falha ao enviar e-mail via SMTP: ' . $e->getMessage(), 0, $e);
        }
    }
}
