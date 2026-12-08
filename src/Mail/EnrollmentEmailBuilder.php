<?php

declare(strict_types=1);

namespace Seteban\Mail;

final class EnrollmentEmailBuilder
{
    /** @param array<string, string> $data */
    public function forSecretaria(
        string $secretariaEmail,
        array $data,
        string $courseName,
        string $unitName,
    ): EmailMessage {
        $nome = self::e($data['nome'] ?? '');
        $email = self::e($data['email'] ?? '');
        $whatsapp = self::e($data['whatsapp'] ?? '');
        $waDigits = preg_replace('/\D+/', '', (string) ($data['whatsapp_digits'] ?? '')) ?? '';
        $candidateWaUrl = $waDigits !== '' ? "https://wa.me/55{$waDigits}" : '';
        $cidadeUf = self::e($data['cidade_uf'] ?? '');
        $igreja = self::e($data['igreja'] ?? '');
        $pastor = self::e(($data['pastor'] ?? '') !== '' ? $data['pastor'] : 'Não informado');
        $curso = self::e($courseName);
        $modalidade = self::e($data['modalidade'] ?? '');
        $unidade = self::e($unitName);
        $obs = ($data['observacoes'] ?? '') !== '' ? nl2br(self::e($data['observacoes'])) : 'Nenhuma observação informada.';

        $waButton = $candidateWaUrl !== ''
            ? '<p style="margin:24px 0 0;"><a href="' . self::e($candidateWaUrl) . '" style="display:inline-block;background:#075E54;color:#FFFFFF;padding:12px 20px;border-radius:8px;text-decoration:none;font-weight:700;">Chamar candidato no WhatsApp</a></p>'
            : '';

        $html = <<<HTML
<!doctype html>
<html lang="pt-BR">
<body style="margin:0;padding:24px;background:#F5F6F8;font-family:Montserrat,Arial,sans-serif;color:#14254A;">
  <div style="max-width:600px;margin:0 auto;background:#FFFFFF;border-radius:12px;overflow:hidden;border:1px solid #DFE2E7;">
    <div style="background:#14254A;color:#FFFFFF;padding:24px 28px;border-bottom:4px solid #E52421;">
      <p style="margin:0;font-size:12px;letter-spacing:1px;text-transform:uppercase;color:#BCC7DC;">SETEBAN-GO · Secretaria Acadêmica</p>
      <h1 style="margin:8px 0 0;font-size:22px;line-height:1.25;">Nova pré-inscrição recebida</h1>
    </div>
    <div style="padding:28px;">
      <table style="width:100%;border-collapse:collapse;font-size:14px;line-height:1.6;">
        <tr><td style="padding:6px 0;font-weight:700;width:36%;">Candidato</td><td style="padding:6px 0;">{$nome}</td></tr>
        <tr><td style="padding:6px 0;font-weight:700;">E-mail</td><td style="padding:6px 0;">{$email}</td></tr>
        <tr><td style="padding:6px 0;font-weight:700;">WhatsApp</td><td style="padding:6px 0;">{$whatsapp}</td></tr>
        <tr><td style="padding:6px 0;font-weight:700;">Cidade / UF</td><td style="padding:6px 0;">{$cidadeUf}</td></tr>
        <tr><td style="padding:6px 0;font-weight:700;">Igreja</td><td style="padding:6px 0;">{$igreja}</td></tr>
        <tr><td style="padding:6px 0;font-weight:700;">Pastor</td><td style="padding:6px 0;">{$pastor}</td></tr>
        <tr><td style="padding:6px 0;font-weight:700;">Curso</td><td style="padding:6px 0;">{$curso}</td></tr>
        <tr><td style="padding:6px 0;font-weight:700;">Modalidade</td><td style="padding:6px 0;">{$modalidade}</td></tr>
        <tr><td style="padding:6px 0;font-weight:700;">Unidade / Polo</td><td style="padding:6px 0;">{$unidade}</td></tr>
        <tr><td style="padding:6px 0;font-weight:700;vertical-align:top;">Observações</td><td style="padding:6px 0;">{$obs}</td></tr>
      </table>
      {$waButton}
    </div>
  </div>
</body>
</html>
HTML;

        $text = implode("\n", [
            'SETEBAN-GO — Nova pré-inscrição recebida',
            '----------------------------------------',
            'Candidato: ' . ($data['nome'] ?? ''),
            'E-mail: ' . ($data['email'] ?? ''),
            'WhatsApp: ' . ($data['whatsapp'] ?? ''),
            'Cidade/UF: ' . ($data['cidade_uf'] ?? ''),
            'Igreja: ' . ($data['igreja'] ?? ''),
            'Pastor: ' . (($data['pastor'] ?? '') !== '' ? $data['pastor'] : 'Não informado'),
            'Curso: ' . $courseName,
            'Modalidade: ' . ($data['modalidade'] ?? ''),
            'Unidade: ' . $unitName,
            'Observações: ' . (($data['observacoes'] ?? '') !== '' ? $data['observacoes'] : 'Nenhuma'),
            $candidateWaUrl !== '' ? 'WhatsApp do candidato: ' . $candidateWaUrl : '',
        ]);

        return new EmailMessage(
            toEmail: $secretariaEmail,
            toName: 'Secretaria SETEBAN-GO',
            subject: 'Pré-inscrição SETEBAN-GO: ' . ($data['nome'] ?? 'Candidato') . ' — ' . $unitName,
            htmlBody: $html,
            textBody: trim($text),
            replyToEmail: $data['email'] ?? null,
            replyToName: $data['nome'] ?? null,
        );
    }

    /** @param array<string, string> $data */
    public function forCandidate(
        array $data,
        string $courseName,
        string $unitName,
        string $whatsappUrl,
        string $cnpj,
    ): EmailMessage {
        $nome = self::e($data['nome'] ?? '');
        $curso = self::e($courseName);
        $modalidade = self::e($data['modalidade'] ?? '');
        $unidade = self::e($unitName);
        $waEscaped = self::e($whatsappUrl);
        $cnpjEscaped = self::e($cnpj);

        $html = <<<HTML
<!doctype html>
<html lang="pt-BR">
<body style="margin:0;padding:24px;background:#F5F6F8;font-family:Montserrat,Arial,sans-serif;color:#14254A;">
  <div style="max-width:600px;margin:0 auto;background:#FFFFFF;border-radius:12px;overflow:hidden;border:1px solid #DFE2E7;">
    <div style="background:#14254A;color:#FFFFFF;padding:24px 28px;border-bottom:4px solid #E52421;">
      <p style="margin:0;font-size:12px;letter-spacing:1px;text-transform:uppercase;color:#BCC7DC;">SETEBAN-GO · Teologia ao seu alcance</p>
      <h1 style="margin:8px 0 0;font-size:22px;line-height:1.25;">Recebemos sua pré-inscrição!</h1>
    </div>
    <div style="padding:28px;font-size:14px;line-height:1.65;">
      <p style="margin-top:0;">Olá, <strong>{$nome}</strong>!</p>
      <p>Sua pré-inscrição no <strong>SETEBAN-GO</strong> foi registrada com sucesso. Confira os dados escolhidos:</p>
      <ul style="padding-left:20px;margin:16px 0;">
        <li><strong>Curso:</strong> {$curso}</li>
        <li><strong>Modalidade:</strong> {$modalidade}</li>
        <li><strong>Unidade / Polo:</strong> {$unidade}</li>
      </ul>
      <h2 style="font-size:16px;margin:20px 0 8px;">Próximos passos</h2>
      <p>Nossa secretaria acadêmica (atendimento segunda, terça e quinta, das 19h às 22h) entrará em contato para orientar sobre documentos, horários e investimento (PIX via CNPJ {$cnpjEscaped}).</p>
      <p style="margin:24px 0 0;">
        <a href="{$waEscaped}" style="display:inline-block;background:#075E54;color:#FFFFFF;padding:12px 20px;border-radius:8px;text-decoration:none;font-weight:700;">Confirmar agora no WhatsApp</a>
      </p>
    </div>
  </div>
</body>
</html>
HTML;

        $text = implode("\n", [
            'Olá, ' . ($data['nome'] ?? '') . '!',
            '',
            'Recebemos sua pré-inscrição no SETEBAN-GO:',
            '- Curso: ' . $courseName,
            '- Modalidade: ' . ($data['modalidade'] ?? ''),
            '- Unidade/Polo: ' . $unitName,
            '',
            'Nossa secretaria acadêmica (segunda, terça e quinta, 19h–22h) entrará em contato para orientar sobre documentos, horários e investimento (PIX CNPJ ' . $cnpj . ').',
            '',
            'Confirme também pelo WhatsApp: ' . $whatsappUrl,
        ]);

        return new EmailMessage(
            toEmail: $data['email'] ?? '',
            toName: $data['nome'] ?? '',
            subject: 'Pré-inscrição recebida — ' . $courseName . ' | SETEBAN-GO',
            htmlBody: $html,
            textBody: $text,
        );
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
