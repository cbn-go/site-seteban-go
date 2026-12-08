<?php

declare(strict_types=1);

namespace Tests\Unit;

use PDO;
use PHPUnit\Framework\TestCase;
use Seteban\Repositories\EnrollmentStoreException;
use Seteban\Repositories\EnrollmentStoreLogger;
use Seteban\Repositories\PdoEnrollmentRepository;
use Seteban\Repositories\LazyPdoEnrollmentRepository;

final class PdoEnrollmentRepositoryTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec(<<<'SQL'
CREATE TABLE seteban_inscricoes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    whatsapp VARCHAR(20) NOT NULL,
    whatsapp_digits VARCHAR(15) NOT NULL,
    cidade_uf VARCHAR(120),
    igreja VARCHAR(150),
    pastor VARCHAR(150),
    curso VARCHAR(80) NOT NULL,
    modalidade VARCHAR(30),
    unidade VARCHAR(30) NOT NULL,
    observacoes TEXT,
    lgpd_consentimento_em TEXT NOT NULL,
    origem VARCHAR(40) NOT NULL DEFAULT 'site-seteban',
    created_at TEXT DEFAULT CURRENT_TIMESTAMP
)
SQL);
    }

    public function testStoreInsertsAllFieldsAndNullsOptionalEmptyValues(): void
    {
        $repo = new PdoEnrollmentRepository($this->pdo);
        $before = date('Y-m-d H:i:s');

        $repo->store([
            'nome' => 'Lucas Ferreira',
            'email' => 'lucas@igreja.org.br',
            'whatsapp' => '(62) 98163-1570',
            'whatsapp_digits' => '62981631570',
            'cidade_uf' => 'Goiânia/GO',
            'igreja' => 'IBN Renovo',
            'pastor' => '',
            'curso' => 'bacharel-livre-em-teologia',
            'modalidade' => 'Presencial',
            'unidade' => 'renovo',
            'observacoes' => '',
            'lgpd' => '1',
        ]);

        $row = $this->pdo->query('SELECT * FROM seteban_inscricoes')->fetch(PDO::FETCH_ASSOC);
        self::assertIsArray($row);
        self::assertSame('Lucas Ferreira', $row['nome']);
        self::assertSame('lucas@igreja.org.br', $row['email']);
        self::assertSame('(62) 98163-1570', $row['whatsapp']);
        self::assertSame('62981631570', $row['whatsapp_digits']);
        self::assertSame('Goiânia/GO', $row['cidade_uf']);
        self::assertSame('IBN Renovo', $row['igreja']);
        self::assertNull($row['pastor']);
        self::assertSame('bacharel-livre-em-teologia', $row['curso']);
        self::assertSame('Presencial', $row['modalidade']);
        self::assertSame('renovo', $row['unidade']);
        self::assertNull($row['observacoes']);
        self::assertSame('site-seteban', $row['origem']);
        self::assertNotEmpty($row['lgpd_consentimento_em']);
        self::assertGreaterThanOrEqual($before, $row['lgpd_consentimento_em']);
    }

    public function testInsertSqlDoesNotContainSelectUpdateOrDelete(): void
    {
        $ref = new \ReflectionClass(PdoEnrollmentRepository::class);
        $const = $ref->getConstant('INSERT_SQL');
        self::assertIsString($const);
        self::assertStringContainsString('INSERT INTO seteban_inscricoes', $const);
        self::assertDoesNotMatchRegularExpression('/\bSELECT\b/i', $const);
        self::assertDoesNotMatchRegularExpression('/\bUPDATE\b/i', $const);
        self::assertDoesNotMatchRegularExpression('/\bDELETE\b/i', $const);
    }

    public function testLazyRepositoryWrapsConnectionFailureAsEnrollmentStoreException(): void
    {
        $repo = new LazyPdoEnrollmentRepository([
            'host' => '127.0.0.1',
            'port' => 59999,
            'database' => 'inexistente',
            'username' => 'nobody',
            'password' => 'invalid',
        ]);

        $this->expectException(EnrollmentStoreException::class);
        $repo->store([
            'nome' => 'Teste',
            'email' => 't@example.com',
            'whatsapp' => '(62) 98163-1570',
            'whatsapp_digits' => '62981631570',
            'cidade_uf' => 'Goiânia/GO',
            'igreja' => 'IB',
            'pastor' => '',
            'curso' => 'bacharel-livre-em-teologia',
            'modalidade' => 'Presencial',
            'unidade' => 'sede',
            'observacoes' => '',
        ]);
    }

    public function testEnrollmentStoreLoggerWritesFailureWithoutPii(): void
    {
        $logPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'seteban-enrollment-' . uniqid('', true) . '.log';
        $logger = new EnrollmentStoreLogger($logPath);

        $logger->logFailure(new EnrollmentStoreException(
            'falha generica',
            0,
            new \RuntimeException('SMTP user lucas@igreja.org.br phone 62981631570'),
        ));

        self::assertFileExists($logPath);
        $contents = file_get_contents($logPath);
        self::assertIsString($contents);
        self::assertStringContainsString('enrollment_store_failed', $contents);
        self::assertStringNotContainsString('lucas@igreja.org.br', $contents);
        self::assertStringNotContainsString('62981631570', $contents);
        self::assertStringContainsString('[redacted-email]', $contents);
        self::assertStringContainsString('[redacted-digits]', $contents);

        @unlink($logPath);
    }
}
