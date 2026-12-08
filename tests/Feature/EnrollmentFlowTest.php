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
use Seteban\Security\ArraySessionStore;
use Seteban\Security\CsrfToken;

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
        $app = $this->makeApp($session, $this->makeRecordingMailer($sent));

        $response = $app->handle(new Request('GET', '/matriculas', ['unidade' => 'anapolis', 'curso' => 'bacharel-livre-em-teologia']));
        $html = $response->body;

        self::assertSame(200, $response->statusCode);
        self::assertSame(1, substr_count($html, '<h1'));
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
        self::assertMatchesRegularExpression('/<option[^>]*value="anapolis"[^>]*selected/', $html);
    }

    public function testPostWithoutValidCsrfReturns403AndDoesNotSendMail(): void
    {
        $session = new ArraySessionStore();
        $sent = [];
        $app = $this->makeApp($session, $this->makeRecordingMailer($sent));

        $response = $app->handle(new Request('POST', '/matriculas', [], [
            '_token' => 'token-invalido',
            'nome' => 'Pedro Alves',
        ]));

        self::assertSame(403, $response->statusCode);
        self::assertCount(0, $sent);
        self::assertStringContainsString('class="alert-danger"', $response->body);
    }

    public function testPostWithInvalidDataReturns422WithFieldErrorsAndPreservesOldInput(): void
    {
        $session = new ArraySessionStore();
        $token = (new CsrfToken($session))->token();
        $sent = [];
        $app = $this->makeApp($session, $this->makeRecordingMailer($sent));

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
        self::assertStringContainsString('value="Pedro Alves"', $response->body);
        self::assertStringContainsString('aria-invalid="true"', $response->body);
        self::assertStringContainsString('class="form-error"', $response->body);
    }

    public function testPostWithHoneypotSilentlyDropsSpamWithoutSendingMail(): void
    {
        $session = new ArraySessionStore();
        $token = (new CsrfToken($session))->token();
        $sent = [];
        $app = $this->makeApp($session, $this->makeRecordingMailer($sent));

        $response = $app->handle(new Request('POST', '/matriculas', [], [
            '_token' => $token,
            'website' => 'https://bot-spam.example',
            'nome' => 'Bot',
        ]));

        self::assertSame(303, $response->statusCode);
        self::assertSame('/matriculas?enviado=1#confirmacao', $response->headers['Location'] ?? null);
        self::assertCount(0, $sent);
    }

    public function testValidPostSendsTwoEmailsRotatesCsrfRedirectsAndRendersWhatsAppConfirmation(): void
    {
        $session = new ArraySessionStore();
        $csrf = new CsrfToken($session);
        $token = $csrf->token();
        $sent = [];
        $app = $this->makeApp($session, $this->makeRecordingMailer($sent));

        $postResponse = $app->handle(new Request('POST', '/matriculas', [], [
            '_token' => $token,
            'website' => '',
            'nome' => 'Lucas Ferreira',
            'email' => 'lucas@igreja.org.br',
            'whatsapp' => '(62) 98163-1570',
            'cidade_uf' => 'Goiânia/GO',
            'igreja' => 'IBN Renovo',
            'pastor' => 'Pr. João',
            'curso' => 'bacharel-livre-em-teologia',
            'modalidade' => 'Presencial',
            'unidade' => 'renovo',
            'observacoes' => 'Aulas aos sábados',
            'lgpd' => '1',
        ]));

        self::assertSame(303, $postResponse->statusCode);
        self::assertSame('/matriculas?enviado=1#confirmacao', $postResponse->headers['Location'] ?? null);
        self::assertCount(2, $sent);
        self::assertSame('secretaria@setebango.com.br', $sent[0]->toEmail);
        self::assertSame('lucas@igreja.org.br', $sent[1]->toEmail);
        self::assertFalse($csrf->verify($token), 'CSRF deve ser rotacionado após envio válido');

        // Segue o PRG GET
        $confirmResponse = $app->handle(new Request('GET', '/matriculas', ['enviado' => '1']));
        self::assertSame(200, $confirmResponse->statusCode);
        self::assertStringContainsString('class="alert-success"', $confirmResponse->body);
        self::assertStringContainsString('Lucas Ferreira', $confirmResponse->body);
        self::assertStringContainsString('https://wa.me/5562981631570?text=', $confirmResponse->body);
        self::assertStringContainsString('Bacharel%20Livre%20em%20Teologia', $confirmResponse->body);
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
        $app = $this->makeApp($session, $failingMailer);

        $response = $app->handle(new Request('POST', '/matriculas', [], [
            '_token' => $token,
            'website' => '',
            'nome' => 'Rebeca Lima',
            'email' => 'rebeca@igreja.org.br',
            'whatsapp' => '(62) 99123-4567',
            'cidade_uf' => 'Rio Verde/GO',
            'igreja' => 'IBN Rio Verde',
            'pastor' => '',
            'curso' => 'bacharel-livre-em-teologia',
            'modalidade' => 'Presencial',
            'unidade' => 'rio-verde',
            'lgpd' => '1',
        ]));

        self::assertSame(503, $response->statusCode);
        self::assertStringContainsString('class="alert-danger"', $response->body);
        self::assertStringContainsString('value="Rebeca Lima"', $response->body);
        self::assertStringContainsString('https://wa.me/5562981631570?text=', $response->body);
    }

    private function makeApp(ArraySessionStore $session, MailerInterface $mailer): Application
    {
        $config = Config::fromDirectory($this->projectRoot . '/config');
        return new Application($this->projectRoot, $config, null, $session, $mailer);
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
