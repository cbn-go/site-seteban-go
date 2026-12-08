<?php

declare(strict_types=1);

namespace Seteban\Mail;

final class ContactEmailBuilder
{
    /** @param array<string, string> $data */
    public function forSecretaria(string $secretariaEmail, array $data): EmailMessage
    {
        $nome = self::e($data['nome'] ?? '');
        $email = self::e($data['email'] ?? '');
        $whatsapp = self::e(($data['whatsapp'] ?? '') !== '' ? $data['whatsapp'] : 'Não informado');
        $assunto = self::e($data['assunto'] ?? 'Outro assunto');
        $mensagem = nl2br(self::e($data['mensagem'] ?? ''));

        $html = <<<HTML
<!doctype html>
<html lang="pt-BR">
<body style="margin:0;padding:24px;background:#F5F6F8;font-family:Montserrat,Arial,sans-serif;color:#14254A;">
  <div style="max-width:600px;margin:0 auto;background:#FFFFFF;border-radius:12px;overflow:hidden;border:1px solid #DFE2E7;">
    <div style="background:#14254A;color:#FFFFFF;padding:24px 28px;border-bottom:4px solid #E52421;">
      <p style="margin:0;font-size:12px;letter-spacing:1px;text-transform:uppercase;color:#BCC7DC;">SETEBAN-GO · Contato pelo site</p>
      <h1 style="margin:8px 0 0;font-size:20px;">{$assunto}</h1>
    </div>
    <div style="padding:28px;font-size:14px;line-height:1.6;">
      <p><strong>Nome:</strong> {$nome}</p>
      <p><strong>E-mail:</strong> {$email}</p>
      <p><strong>WhatsApp:</strong> {$whatsapp}</p>
      <hr style="border:0;border-top:1px solid #DFE2E7;margin:16px 0;">
      <p>{$mensagem}</p>
    </div>
  </div>
</body>
</html>
HTML;

        $text = implode("\n", [
            'SETEBAN-GO — Mensagem enviada pelo site',
            'Assunto: ' . ($data['assunto'] ?? 'Outro assunto'),
            'Nome: ' . ($data['nome'] ?? ''),
            'E-mail: ' . ($data['email'] ?? ''),
            'WhatsApp: ' . (($data['whatsapp'] ?? '') !== '' ? $data['whatsapp'] : 'Não informado'),
            '',
            $data['mensagem'] ?? '',
        ]);

        return new EmailMessage(
            toEmail: $secretariaEmail,
            toName: 'Secretaria SETEBAN-GO',
            subject: '[Contato Site] ' . ($data['assunto'] ?? 'Mensagem') . ' — ' . ($data['nome'] ?? ''),
            htmlBody: $html,
            textBody: $text,
            replyToEmail: $data['email'] ?? null,
            replyToName: $data['nome'] ?? null,
        );
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
