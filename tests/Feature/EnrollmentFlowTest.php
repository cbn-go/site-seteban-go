<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;
use Seteban\Application;
use Seteban\Config\Config;
use Seteban\Http\Request;
use Seteban\Mail\EmailMessage;
use Seteban\Mail\MailerException;
use Seteban\Mail\MailerInterface;
use Seteban\Repositories\EnrollmentRepositoryInterface;
use Seteban\Repositories\EnrollmentStoreLogger;
use Seteban\Security\ArraySessionStore;
use Seteban\Security\CsrfToken;
use Tests\Support\RecordingEnrollmentRepository;

final class EnrollmentFlowTest extends TestCase
{
    private string $projectRoot;

    protected function setUp(): void
    {
        $this->projectRoot = dirname(__DIR__, 2);
    }

    public function testGetMatriculasRendersFullFormWithCsrfHoneypotAndPreselectedUnit(): void
    {
        $session = new ArraySessionStore();
        $repo = new RecordingEnrollmentRepository();
        $app = $this->makeApp($session, $this->makeRecordingMailer($sent), $repo);

        $response = $app->handle(new Request('GET', '/matriculas', ['unidade' => 'sede', 'curso' => 'bacharel-livre-em-teologia']));
        $html = $response->body;

        self::assertSame(200, $response->statusCode);
        self::assertSame(1, substr_count($html, '<h1'));
        self::assertStringContainsString('R$ 120,00', $html);
        self::assertStringContainsString('R$ 80,00', $html);
        self::assertStringContainsString('R$ 400,00', $html);
        self::assertStringNotContainsString('Semipresencial', $html);
        self::assertStringNotContainsString('valores a confirmar com a secretaria', $html);
        self::assertStringContainsString('name="_token"', $html);
        self::assertStringContainsString('name="website"', $html);
        self::assertStringContainsString('name="nome"', $html);
        self::assertStringContainsString('name="email"', $html);
        self::assertStringContainsString('name="whatsapp"', $html);
        self::assertStringContainsString('name="cidade_uf"', $html);
        self::assertStringContainsString('name="igreja"', $html);
        self::assertStringContainsString('name="pastor"', $html);
        self::assertStringContainsString('name="curso"', $html);
        self::assertStringContainsString('name="modalidade"', $html);
        self::assertStringContainsString('name="unidade"', $html);
        self::assertStringContainsString('name="lgpd"', $html);
        self::assertMatchesRegularExpression('/<option[^>]*value="sede"[^>]*selected/', $html);
        self::assertStringContainsString('value="bacharel-livre-em-teologia"', $html);
        self::assertStringContainsString('value="teologia-basica"', $html);
        self::assertStringContainsString('value="EAD"', $html);
        self::assertStringNotContainsString('value="renovo"', $html);
        self::assertStringNotContainsString('value="filadelfia"', $html);
        self::assertCount(0, $repo->stored);
    }

    public function testGetMatriculasForTeologiaBasicaOffersOnlyExtensionsAndPresencial(): void
    {
        $session = new ArraySessionStore();
        $repo = new RecordingEnrollmentRepository();
        $app = $this->makeApp($session, $this->makeRecordingMailer($sent), $repo);

        $html = $app->handle(new Request('GET', '/matriculas', ['curso' => 'teologia-basica', 'unidade' => 'renovo']))->body;

        self::assertStringContainsString('value="renovo"', $html);
        self::assertStringContainsString('value="filadelfia"', $html);
        self::assertStringNotContainsString('value="sede"', $html);
        self::assertStringNotContainsString('value="EAD"', $html);
        self::assertMatchesRegularExpression('/<option[^>]*value="renovo"[^>]*selected/', $html);
        self::assertStringContainsString('R$ 120,00', $html);
    }

    public function testGetMatriculasDoesNotPreselectExtensionForBacharel(): void
    {
        $session = new ArraySessionStore();
        $repo = new RecordingEnrollmentRepository();
        $app = $this->makeApp($session, $this->makeRecordingMailer($sent), $repo);

        $html = $app->handle(new Request('GET', '/matriculas', ['unidade' => 'renovo', 'curso' => 'bacharel-livre-em-teologia']))->body;

        self::assertDoesNotMatchRegularExpression('/<option[^>]*value="renovo"[^>]*selected/', $html);
        self::assertStringNotContainsString('value="renovo"', $html);
    }

    public function testPostWithoutValidCsrfReturns403AndDoesNotSendMailOrStore(): void
    {
        $session = new ArraySessionStore();
        $sent = [];
        $repo = new RecordingEnrollmentRepository();
        $app = $this->makeApp($session, $this->makeRecordingMailer($sent), $repo);

        $response = $app->handle(new Request('POST', '/matriculas', [], [
            '_token' => 'token-invalido',
            'nome' => 'Pedro Alves',
        ]));

        self::assertSame(403, $response->statusCode);
        self::assertCount(0, $sent);
        self::assertCount(0, $repo->stored);
        self::assertStringContainsString('class="alert-danger"', $response->body);
    }

    public function testPostWithInvalidDataReturns422WithoutMailOrStore(): void
    {
        $session = new ArraySessionStore();
        $token = (new CsrfToken($session))->token();
        $sent = [];
        $repo = new RecordingEnrollmentRepository();
        $app = $this->makeApp($session, $this->makeRecordingMailer($sent), $repo);

        $response = $app->handle(new Request('POST', '/matriculas', [], [
            '_token' => $token,
            'nome' => 'Pedro Alves',
            'email' => 'email-invalido',
            'whatsapp' => '123',
            'cidade_uf' => 'Goiânia/GO',
            'igreja' => 'IV IB Goiânia',
            'curso' => 'bacharel-livre-em-teologia',
            'modalidade' => 'Presencial',
            'unidade' => 'sede',
            'lgpd' => '',
        ]));

        self::assertSame(422, $response->statusCode);
        self::assertCount(0, $sent);
        self::assertCount(0, $repo->stored);
        self::assertStringContainsString('value="Pedro Alves"', $response->body);
        self::assertStringContainsString('aria-invalid="true"', $response->body);
        self::assertStringContainsString('class="form-error"', $response->body);
    }

    public function testPostWithHoneypotSilentlyDropsSpamWithoutMailOrStore(): void
    {
        $session = new ArraySessionStore();
        $token = (new CsrfToken($session))->token();
        $sent = [];
        $repo = new RecordingEnrollmentRepository();
        $app = $this->makeApp($session, $this->makeRecordingMailer($sent), $repo);

        $response = $app->handle(new Request('POST', '/matriculas', [], [
            '_token' => $token,
            'website' => 'https://bot-spam.example',
            'nome' => 'Bot',
        ]));

        self::assertSame(303, $response->statusCode);
        self::assertSame('/matriculas?enviado=1#confirmacao', $response->headers['Location'] ?? null);
        self::assertCount(0, $sent);
        self::assertCount(0, $repo->stored);
    }

    public function testValidPostStoresEnrollmentSendsTwoEmailsAndRedirects(): void
    {
        $session = new ArraySessionStore();
        $csrf = new CsrfToken($session);
        $token = $csrf->token();
        $sent = [];
        $repo = new RecordingEnrollmentRepository();
        $app = $this->makeApp($session, $this->makeRecordingMailer($sent), $repo);

        $postResponse = $app->handle(new Request('POST', '/matriculas', [], [
            '_token' => $token,
            'website' => '',
            'nome' => 'Lucas Ferreira',
            'email' => 'lucas@igreja.org.br',
            'whatsapp' => '(62) 98163-1570',
            'cidade_uf' => 'Goiânia/GO',
            'igreja' => 'IV IB Goiânia',
            'pastor' => 'Pr. João',
            'curso' => 'bacharel-livre-em-teologia',
            'modalidade' => 'Presencial',
            'unidade' => 'sede',
            'observacoes' => 'Aulas à noite',
            'lgpd' => '1',
        ]));

        self::assertSame(303, $postResponse->statusCode);
        self::assertSame('/matriculas?enviado=1#confirmacao', $postResponse->headers['Location'] ?? null);
        self::assertCount(1, $repo->stored);
        self::assertSame('Lucas Ferreira', $repo->stored[0]['nome']);
        self::assertSame('lucas@igreja.org.br', $repo->stored[0]['email']);
        self::assertSame('62981631570', $repo->stored[0]['whatsapp_digits']);
        self::assertSame('sede', $repo->stored[0]['unidade']);
        self::assertCount(2, $sent);
        self::assertSame('secretaria@setebango.com.br', $sent[0]->toEmail);
        self::assertSame('lucas@igreja.org.br', $sent[1]->toEmail);
        self::assertFalse($csrf->verify($token), 'CSRF deve ser rotacionado após envio válido');

        $confirmResponse = $app->handle(new Request('GET', '/matriculas', ['enviado' => '1']));
        self::assertSame(200, $confirmResponse->statusCode);
        self::assertStringContainsString('class="alert-success"', $confirmResponse->body);
        self::assertStringContainsString('Lucas Ferreira', $confirmResponse->body);
        self::assertStringContainsString('https://wa.me/5562981631570?text=', $confirmResponse->body);
        self::assertStringContainsString('Bacharel%20Livre%20em%20Teologia', $confirmResponse->body);
    }

    public function testDatabaseFailureStillSendsMailRedirectsAndLogsWithoutPii(): void
    {
        $session = new ArraySessionStore();
        $token = (new CsrfToken($session))->token();
        $sent = [];
        $repo = new RecordingEnrollmentRepository(shouldFail: true, failureMessage: 'SQLSTATE[HY000] candidate lucas@igreja.org.br 62981631570');
        $logPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'seteban-enroll-flow-' . uniqid('', true) . '.log';
        $logger = new EnrollmentStoreLogger($logPath);
        $app = $this->makeApp($session, $this->makeRecordingMailer($sent), $repo, $logger);

        $postResponse = $app->handle(new Request('POST', '/matriculas', [], [
            '_token' => $token,
            'website' => '',
            'nome' => 'Lucas Ferreira',
            'email' => 'lucas@igreja.org.br',
            'whatsapp' => '(62) 98163-1570',
            'cidade_uf' => 'Goiânia/GO',
            'igreja' => 'IV IB Goiânia',
            'pastor' => 'Pr. João',
            'curso' => 'bacharel-livre-em-teologia',
            'modalidade' => 'Presencial',
            'unidade' => 'sede',
            'observacoes' => 'Aulas à noite',
            'lgpd' => '1',
        ]));

        self::assertSame(303, $postResponse->statusCode);
        self::assertCount(0, $repo->stored);
        self::assertCount(2, $sent);
        self::assertFileExists($logPath);
        $log = file_get_contents($logPath);
        self::assertIsString($log);
        self::assertStringContainsString('enrollment_store_failed', $log);
        self::assertStringNotContainsString('lucas@igreja.org.br', $log);
        self::assertStringNotContainsString('62981631570', $log);
        self::assertStringNotContainsString('Lucas Ferreira', $postResponse->body); // redirect sem corpo de erro

        @unlink($logPath);
    }

    public function testSmtpFailureReturns503PreservesInputAndOffersWhatsAppFallback(): void
    {
        $session = new ArraySessionStore();
        $token = (new CsrfToken($session))->token();
        $failingMailer = new class implements MailerInterface {
            public function send(EmailMessage $message): void
            {
                throw new MailerException('SMTP timeout');
            }
        };
        $repo = new RecordingEnrollmentRepository();
        $app = $this->makeApp($session, $failingMailer, $repo);

        $response = $app->handle(new Request('POST', '/matriculas', [], [
            '_token' => $token,
            'website' => '',
            'nome' => 'Rebeca Lima',
            'email' => 'rebeca@igreja.org.br',
            'whatsapp' => '(62) 99123-4567',
            'cidade_uf' => 'Goiânia/GO',
            'igreja' => 'IV IB Goiânia',
            'pastor' => '',
            'curso' => 'bacharel-livre-em-teologia',
            'modalidade' => 'Presencial',
            'unidade' => 'sede',
            'lgpd' => '1',
        ]));

        self::assertSame(503, $response->statusCode);
        self::assertCount(1, $repo->stored, 'Mesmo com falha SMTP a pré-inscrição já foi gravada');
        self::assertStringContainsString('class="alert-danger"', $response->body);
        self::assertStringContainsString('value="Rebeca Lima"', $response->body);
        self::assertStringContainsString('https://wa.me/5562981631570?text=', $response->body);
    }

    public function testPostRejectsSemipresencialAndExtensionUnitsForBacharel(): void
    {
        $session = new ArraySessionStore();
        $token = (new CsrfToken($session))->token();
        $sent = [];
        $repo = new RecordingEnrollmentRepository();
        $app = $this->makeApp($session, $this->makeRecordingMailer($sent), $repo);

        $base = [
            '_token' => $token,
            'website' => '',
            'nome' => 'Lucas Ferreira',
            'email' => 'lucas@igreja.org.br',
            'whatsapp' => '(62) 98163-1570',
            'cidade_uf' => 'Goiânia/GO',
            'igreja' => 'IBN Renovo',
            'pastor' => '',
            'curso' => 'bacharel-livre-em-teologia',
            'modalidade' => 'Semipresencial',
            'unidade' => 'sede',
            'lgpd' => '1',
        ];

        $semi = $app->handle(new Request('POST', '/matriculas', [], $base));
        self::assertSame(422, $semi->statusCode);
        self::assertCount(0, $repo->stored);

        $base['_token'] = (new CsrfToken($session))->token();
        $base['modalidade'] = 'Presencial';
        $base['unidade'] = 'renovo';
        $renovo = $app->handle(new Request('POST', '/matriculas', [], $base));
        self::assertSame(422, $renovo->statusCode);

        $base['_token'] = (new CsrfToken($session))->token();
        $base['unidade'] = 'filadelfia';
        $filadelfia = $app->handle(new Request('POST', '/matriculas', [], $base));
        self::assertSame(422, $filadelfia->statusCode);
        self::assertCount(0, $sent);
        self::assertCount(0, $repo->stored);
    }

    public function testValidBacharelEadStoresEmptyUnitAndRedirects(): void
    {
        $session = new ArraySessionStore();
        $token = (new CsrfToken($session))->token();
        $sent = [];
        $repo = new RecordingEnrollmentRepository();
        $app = $this->makeApp($session, $this->makeRecordingMailer($sent), $repo);

        $response = $app->handle(new Request('POST', '/matriculas', [], [
            '_token' => $token,
            'website' => '',
            'nome' => 'Ana Souza',
            'email' => 'ana@igreja.org.br',
            'whatsapp' => '(62) 98163-1570',
            'cidade_uf' => 'Goiânia/GO',
            'igreja' => 'IV IB Goiânia',
            'curso' => 'bacharel-livre-em-teologia',
            'modalidade' => 'EAD',
            'unidade' => '',
            'lgpd' => '1',
        ]));

        self::assertSame(303, $response->statusCode);
        self::assertCount(1, $repo->stored);
        self::assertSame('', $repo->stored[0]['unidade']);
        self::assertSame('EAD', $repo->stored[0]['modalidade']);
        self::assertCount(2, $sent);
        self::assertStringContainsString('EAD', $sent[0]->htmlBody);
    }

    public function testValidTeologiaBasicaAtExtensionsRedirects(): void
    {
        foreach (['renovo', 'filadelfia'] as $unidade) {
            $session = new ArraySessionStore();
            $token = (new CsrfToken($session))->token();
            $sent = [];
            $repo = new RecordingEnrollmentRepository();
            $app = $this->makeApp($session, $this->makeRecordingMailer($sent), $repo);

            $response = $app->handle(new Request('POST', '/matriculas', [], [
                '_token' => $token,
                'website' => '',
                'nome' => 'Bruno Lima',
                'email' => 'bruno@igreja.org.br',
                'whatsapp' => '(62) 98163-1570',
                'cidade_uf' => 'Goiânia/GO',
                'igreja' => 'IBN',
                'curso' => 'teologia-basica',
                'modalidade' => 'Presencial',
                'unidade' => $unidade,
                'lgpd' => '1',
            ]));

            self::assertSame(303, $response->statusCode, $unidade);
            self::assertSame($unidade, $repo->stored[0]['unidade']);
            self::assertSame('teologia-basica', $repo->stored[0]['curso']);
        }
    }

    public function testPostRejectsInvalidCourseModalityAndUnitCombinations(): void
    {
        $session = new ArraySessionStore();
        $sent = [];
        $repo = new RecordingEnrollmentRepository();
        $app = $this->makeApp($session, $this->makeRecordingMailer($sent), $repo);

        $cases = [
            ['curso' => 'bacharel-livre-em-teologia', 'modalidade' => 'Presencial', 'unidade' => 'renovo'],
            ['curso' => 'teologia-basica', 'modalidade' => 'Presencial', 'unidade' => 'sede'],
            ['curso' => 'teologia-basica', 'modalidade' => 'EAD', 'unidade' => ''],
        ];

        foreach ($cases as $case) {
            $response = $app->handle(new Request('POST', '/matriculas', [], [
                '_token' => (new CsrfToken($session))->token(),
                'website' => '',
                'nome' => 'Carla Dias',
                'email' => 'carla@igreja.org.br',
                'whatsapp' => '(62) 98163-1570',
                'cidade_uf' => 'Goiânia/GO',
                'igreja' => 'IBN',
                'curso' => $case['curso'],
                'modalidade' => $case['modalidade'],
                'unidade' => $case['unidade'],
                'lgpd' => '1',
            ]));
            self::assertSame(422, $response->statusCode, $case['curso'] . ' ' . $case['modalidade'] . ' ' . $case['unidade']);
        }

        self::assertCount(0, $sent);
        self::assertCount(0, $repo->stored);
    }

    private function makeApp(
        ArraySessionStore $session,
        MailerInterface $mailer,
        ?EnrollmentRepositoryInterface $enrollments = null,
        ?EnrollmentStoreLogger $enrollmentLogger = null,
    ): Application {
        $config = Config::fromDirectory($this->projectRoot . '/config');
        return new Application(
            $this->projectRoot,
            $config,
            null,
            $session,
            $mailer,
            $enrollments ?? new RecordingEnrollmentRepository(),
            $enrollmentLogger,
        );
    }

    /** @param list<EmailMessage>|null $sent */
    private function makeRecordingMailer(?array &$sent): MailerInterface
    {
        $sent = [];
        return new class ($sent) implements MailerInterface {
            /** @param list<EmailMessage> $sent */
            public function __construct(private array &$sent)
            {
            }

            public function send(EmailMessage $message): void
            {
                $this->sent[] = $message;
            }
        };
    }
}
