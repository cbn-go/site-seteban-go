<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;
use Seteban\Application;
use Seteban\Config\Config;
use Seteban\Http\Request;
use Seteban\Mail\EmailMessage;
use Seteban\Mail\MailerInterface;
use Seteban\Security\ArraySessionStore;
use Seteban\Security\CsrfToken;

final class ContactFlowTest extends TestCase
{
    private string $projectRoot;

    protected function setUp(): void
    {
        $this->projectRoot = dirname(__DIR__, 2);
    }

    public function testGetContatoRendersChannelsFormAndGoianiaUnitAddresses(): void
    {
        $session = new ArraySessionStore();
        $sent = [];
        $app = $this->makeApp($session, $sent);

        $response = $app->handle(new Request('GET', '/contato'));
        $html = $response->body;

        self::assertSame(200, $response->statusCode);
        self::assertSame(1, substr_count($html, '<h1'));
        self::assertStringContainsString('name="_token"', $html);
        self::assertStringContainsString('name="mensagem"', $html);
        self::assertStringContainsString('Av. Independência, nº 4565', $html);
        self::assertStringContainsString('Extensão Renovo', $html);
        self::assertStringContainsString('Extensão Filadélfia', $html);
        // Anápolis e Rio Verde são independentes e não aparecem neste site.
        self::assertStringNotContainsString('Anápolis', $html);
        self::assertStringNotContainsString('Rio Verde', $html);
    }

    public function testValidContactPostSendsMailToSecretariaAndRedirects(): void
    {
        $session = new ArraySessionStore();
        $token = (new CsrfToken($session))->token();
        $sent = [];
        $app = $this->makeApp($session, $sent);

        $response = $app->handle(new Request('POST', '/contato', [], [
            '_token' => $token,
            'website' => '',
            'nome' => 'Daniel Costa',
            'email' => 'daniel@igreja.org.br',
            'whatsapp' => '(62) 98163-1570',
            'assunto' => 'Cursos e horários',
            'mensagem' => 'Gostaria de informações sobre as turmas de Goiânia.',
            'lgpd' => '1',
        ]));

        self::assertSame(303, $response->statusCode);
        self::assertSame('/contato?enviado=1#confirmacao', $response->headers['Location'] ?? null);
        self::assertCount(1, $sent);
        self::assertSame('secretaria@setebango.com.br', $sent[0]->toEmail);
        self::assertSame('daniel@igreja.org.br', $sent[0]->replyToEmail);
        self::assertStringContainsString('Daniel Costa', $sent[0]->htmlBody);

        $confirm = $app->handle(new Request('GET', '/contato', ['enviado' => '1']));
        self::assertSame(200, $confirm->statusCode);
        self::assertStringContainsString('class="alert-success"', $confirm->body);
    }

    /** @param list<EmailMessage> $sent */
    private function makeApp(ArraySessionStore $session, array &$sent): Application
    {
        $mailer = new class ($sent) implements MailerInterface {
            /** @param list<EmailMessage> $sent */
            public function __construct(private array &$sent)
            {
            }

            public function send(EmailMessage $message): void
            {
                $this->sent[] = $message;
            }
        };
        $config = Config::fromDirectory($this->projectRoot . '/config');
        return new Application($this->projectRoot, $config, null, $session, $mailer);
    }
}
