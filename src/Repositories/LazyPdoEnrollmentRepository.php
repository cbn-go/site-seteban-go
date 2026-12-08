<?php

declare(strict_types=1);

namespace Seteban\Repositories;

use PDO;
use PDOException;
use Throwable;

/**
 * Abre a conexão MySQL apenas no INSERT, para que falha de banco
 * seja capturada no fluxo de pré-inscrição (e-mail/WhatsApp seguem).
 */
final class LazyPdoEnrollmentRepository implements EnrollmentRepositoryInterface
{
    private ?PdoEnrollmentRepository $inner = null;

    /**
     * @param array{host: string, port: int, database: string, username: string, password: string} $connection
     */
    public function __construct(
        private readonly array $connection,
    ) {
    }

    public function store(array $validated): void
    {
        $this->inner()->store($validated);
    }

    private function inner(): PdoEnrollmentRepository
    {
        if ($this->inner !== null) {
            return $this->inner;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $this->connection['host'],
            $this->connection['port'],
            $this->connection['database'],
        );

        try {
            $pdo = new PDO($dsn, $this->connection['username'], $this->connection['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            throw new EnrollmentStoreException(
                'Não foi possível conectar ao banco para gravar a pré-inscrição (código ' . ($e->getCode() ?: 'n/d') . ').',
                0,
                $e,
            );
        } catch (Throwable $e) {
            throw new EnrollmentStoreException(
                'Erro inesperado ao conectar ao banco para gravar a pré-inscrição.',
                0,
                $e,
            );
        }

        return $this->inner = new PdoEnrollmentRepository($pdo);
    }
}
