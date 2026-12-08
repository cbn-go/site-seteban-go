<?php

declare(strict_types=1);

namespace Seteban\Forms;

final class ContactValidator
{
    /** @var list<string> */
    private const ALLOWED_SUBJECTS = [
        'Matrículas',
        'Cursos e horários',
        'Documentos',
        'Outro assunto',
    ];

    /** @param array<string, mixed> $input */
    public function validate(array $input): ValidationResult
    {
        $honeypot = trim((string) ($input['website'] ?? ''));
        if ($honeypot !== '') {
            return new ValidationResult(valid: true, data: [], errors: [], isSpam: true);
        }

        $rawEmail = (string) ($input['email'] ?? '');
        $hasHeaderInjection = preg_match('/[\r\n\0]/', $rawEmail) === 1;

        $nome = EnrollmentValidator::cleanSingleLine($input['nome'] ?? '');
        $email = EnrollmentValidator::cleanSingleLine($rawEmail);
        $whatsappRaw = EnrollmentValidator::cleanSingleLine($input['whatsapp'] ?? '');
        $assunto = EnrollmentValidator::cleanSingleLine($input['assunto'] ?? 'Outro assunto');
        $mensagem = EnrollmentValidator::cleanMultiLine($input['mensagem'] ?? '');
        $lgpd = strtolower(trim((string) ($input['lgpd'] ?? '')));

        $errors = [];

        if (mb_strlen($nome) < 3 || mb_strlen($nome) > 120) {
            $errors['nome'] = 'Informe seu nome (mínimo de 3 caracteres).';
        }

        if ($hasHeaderInjection || $email === '' || mb_strlen($email) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Informe um endereço de e-mail válido.';
        }

        $phoneFormatted = '';
        $phoneDigits = '';
        if ($whatsappRaw !== '') {
            $normalized = EnrollmentValidator::normalizeBrazilianPhoneDigits($whatsappRaw);
            if ($normalized === null) {
                $errors['whatsapp'] = 'Informe um WhatsApp válido com DDD ou deixe em branco.';
                $phoneFormatted = $whatsappRaw;
            } else {
                $phoneDigits = $normalized;
                $phoneFormatted = EnrollmentValidator::formatBrazilianPhone($normalized);
            }
        }

        if (!in_array($assunto, self::ALLOWED_SUBJECTS, true)) {
            $assunto = 'Outro assunto';
        }

        if (mb_strlen($mensagem) < 10 || mb_strlen($mensagem) > 2000) {
            $errors['mensagem'] = 'Escreva sua mensagem (entre 10 e 2000 caracteres).';
        }

        if (!in_array($lgpd, ['1', 'on', 'true'], true)) {
            $errors['lgpd'] = 'É necessário autorizar o contato para enviar sua mensagem.';
        }

        return new ValidationResult(
            valid: $errors === [],
            data: [
                'nome' => $nome,
                'email' => $email,
                'whatsapp' => $phoneFormatted,
                'whatsapp_digits' => $phoneDigits,
                'assunto' => $assunto,
                'mensagem' => $mensagem,
                'lgpd' => in_array($lgpd, ['1', 'on', 'true'], true) ? '1' : '',
            ],
            errors: $errors,
            isSpam: false,
        );
    }
}
