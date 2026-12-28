<?php

declare(strict_types=1);

namespace Seteban\Forms;

final class EnrollmentValidator
{
    /** @var list<string> */
    private const ALLOWED_MODALITIES = ['Presencial', 'EAD'];

    /**
     * @param list<string> $validCourseSlugs
     * @param list<string> $validUnitSlugs
     */
    public function __construct(
        private readonly array $validCourseSlugs,
        private readonly array $validUnitSlugs,
    ) {
    }

    /** @param array<string, mixed> $input */
    public function validate(array $input): ValidationResult
    {
        $honeypot = trim((string) ($input['website'] ?? ''));
        if ($honeypot !== '') {
            return new ValidationResult(valid: true, data: [], errors: [], isSpam: true);
        }

        $rawEmail = (string) ($input['email'] ?? '');
        $hasHeaderInjection = preg_match('/[\r\n\0]/', $rawEmail) === 1;

        $nome = self::cleanSingleLine($input['nome'] ?? '');
        $email = self::cleanSingleLine($rawEmail);
        $whatsappRaw = self::cleanSingleLine($input['whatsapp'] ?? '');
        $cidadeUf = self::cleanSingleLine($input['cidade_uf'] ?? '');
        $igreja = self::cleanSingleLine($input['igreja'] ?? '');
        $pastor = self::cleanSingleLine($input['pastor'] ?? '');
        $curso = self::cleanSingleLine($input['curso'] ?? '');
        $modalidade = self::cleanSingleLine($input['modalidade'] ?? '');
        $unidade = self::cleanSingleLine($input['unidade'] ?? '');
        $observacoes = self::cleanMultiLine($input['observacoes'] ?? '');
        $lgpd = strtolower(trim((string) ($input['lgpd'] ?? '')));

        $errors = [];

        if (mb_strlen($nome) < 3 || mb_strlen($nome) > 120) {
            $errors['nome'] = 'Informe seu nome completo (mínimo de 3 caracteres).';
        }

        if ($hasHeaderInjection || $email === '' || mb_strlen($email) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Informe um endereço de e-mail válido.';
        }

        $phoneDigits = self::normalizeBrazilianPhoneDigits($whatsappRaw);
        if ($phoneDigits === null) {
            $errors['whatsapp'] = 'Informe um WhatsApp válido com DDD (ex.: (62) 98163-1570).';
        }

        if (mb_strlen($cidadeUf) < 2 || mb_strlen($cidadeUf) > 80) {
            $errors['cidade_uf'] = 'Informe sua cidade e estado (ex.: Goiânia/GO).';
        }

        if (mb_strlen($igreja) < 2 || mb_strlen($igreja) > 120) {
            $errors['igreja'] = 'Informe a igreja em que congrega.';
        }

        if (mb_strlen($pastor) > 120) {
            $errors['pastor'] = 'O nome do pastor deve ter no máximo 120 caracteres.';
        }

        if ($curso === '' || !in_array($curso, $this->validCourseSlugs, true)) {
            $errors['curso'] = 'Selecione um curso válido.';
        }

        if ($modalidade === '' || !in_array($modalidade, self::ALLOWED_MODALITIES, true)) {
            $errors['modalidade'] = 'Selecione a modalidade Presencial ou EAD.';
        }

        if (strcasecmp($modalidade, 'EAD') === 0) {
            $unidade = '';
        } elseif ($unidade === '' || !in_array($unidade, $this->validUnitSlugs, true)) {
            $errors['unidade'] = 'Selecione uma unidade válida.';
        }

        if (mb_strlen($observacoes) > 1000) {
            $errors['observacoes'] = 'As observações devem ter no máximo 1000 caracteres.';
        }

        if (!in_array($lgpd, ['1', 'on', 'true'], true)) {
            $errors['lgpd'] = 'É necessário autorizar o uso dos dados conforme a LGPD para concluir a pré-inscrição.';
        }

        $formattedPhone = $phoneDigits !== null ? self::formatBrazilianPhone($phoneDigits) : $whatsappRaw;

        return new ValidationResult(
            valid: $errors === [],
            data: [
                'nome' => $nome,
                'email' => $email,
                'whatsapp' => $formattedPhone,
                'whatsapp_digits' => $phoneDigits ?? '',
                'cidade_uf' => $cidadeUf,
                'igreja' => $igreja,
                'pastor' => $pastor,
                'curso' => $curso,
                'modalidade' => $modalidade,
                'unidade' => $unidade,
                'observacoes' => $observacoes,
                'lgpd' => in_array($lgpd, ['1', 'on', 'true'], true) ? '1' : '',
            ],
            errors: $errors,
            isSpam: false,
        );
    }

    public static function normalizeBrazilianPhoneDigits(string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ((strlen($digits) === 12 || strlen($digits) === 13) && str_starts_with($digits, '55')) {
            $digits = substr($digits, 2);
        }

        if (preg_match('/^[1-9]{2}(?:9\d{8}|[2-9]\d{7})$/', $digits) !== 1) {
            return null;
        }

        return $digits;
    }

    public static function formatBrazilianPhone(string $digits): string
    {
        if (strlen($digits) === 11) {
            return sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 5), substr($digits, 7, 4));
        }

        return sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 4), substr($digits, 6, 4));
    }

    public static function cleanSingleLine(mixed $value): string
    {
        $str = is_scalar($value) ? (string) $value : '';
        $str = preg_replace('/[\x00-\x1F\x7F]+/', ' ', $str) ?? '';

        return trim(preg_replace('/\s+/', ' ', $str) ?? '');
    }

    public static function cleanMultiLine(mixed $value): string
    {
        $str = is_scalar($value) ? (string) $value : '';
        $str = str_replace("\0", '', $str);
        $str = str_replace(["\r\n", "\r"], "\n", $str);

        return trim($str);
    }
}
