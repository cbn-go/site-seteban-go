<?php

declare(strict_types=1);

namespace Seteban\Repositories;

use PDO;
use PDOException;
use Throwable;

final class PdoEnrollmentRepository implements EnrollmentRepositoryInterface
{
    private const ORIGIN = 'site-seteban';

    private const INSERT_SQL = <<<'SQL'
INSERT INTO seteban_inscricoes (
    nome,
    email,
    whatsapp,
    whatsapp_digits,
    cidade_uf,
    igreja,
    pastor,
    curso,
    modalidade,
    unidade,
    observacoes,
    lgpd_consentimento_em,
    origem
) VALUES (
    :nome,
    :email,
    :whatsapp,
    :whatsapp_digits,
    :cidade_uf,
    :igreja,
    :pastor,
    :curso,
    :modalidade,
    :unidade,
    :observacoes,
    :lgpd_consentimento_em,
    :origem
)
SQL;

    public function __construct(
        private readonly PDO $pdo,
    ) {
    }

    public function store(array $validated): void
    {
        try {
            $stmt = $this->pdo->prepare(self::INSERT_SQL);
            $ok = $stmt->execute([
                'nome' => $validated['nome'] ?? '',
                'email' => $validated['email'] ?? '',
                'whatsapp' => $validated['whatsapp'] ?? '',
                'whatsapp_digits' => $validated['whatsapp_digits'] ?? '',
                'cidade_uf' => self::nullableString($validated['cidade_uf'] ?? ''),
                'igreja' => self::nullableString($validated['igreja'] ?? ''),
                'pastor' => self::nullableString($validated['pastor'] ?? ''),
                'curso' => $validated['curso'] ?? '',
                'modalidade' => self::nullableString($validated['modalidade'] ?? ''),
                'unidade' => $validated['unidade'] ?? '',
                'observacoes' => self::nullableString($validated['observacoes'] ?? ''),
                'lgpd_consentimento_em' => date('Y-m-d H:i:s'),
                'origem' => self::ORIGIN,
            ]);

            if ($ok === false) {
                throw new EnrollmentStoreException('Falha ao executar INSERT em seteban_inscricoes.');
            }
        } catch (EnrollmentStoreException $e) {
            throw $e;
        } catch (PDOException $e) {
            throw new EnrollmentStoreException(
                'Erro PDO ao gravar pré-inscrição (código ' . ($e->getCode() ?: 'n/d') . ').',
                0,
                $e,
            );
        } catch (Throwable $e) {
            throw new EnrollmentStoreException(
                'Erro inesperado ao gravar pré-inscrição.',
                0,
                $e,
            );
        }
    }

    private static function nullableString(string $value): ?string
    {
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
