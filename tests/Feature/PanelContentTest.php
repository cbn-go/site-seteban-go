<?php

declare(strict_types=1);

namespace Tests\Feature;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Seteban\Application;
use Seteban\Config\Config;
use Seteban\Content\Source\ContentSourceInterface;
use Seteban\Content\Source\DatabaseContentReader;
use Seteban\Http\Request;
use Seteban\Mail\EmailMessage;
use Seteban\Mail\MailerInterface;
use Seteban\Security\ArraySessionStore;
use Seteban\Security\CsrfToken;
use Tests\Support\PanelContentDatabase;
use Tests\Support\RecordingEnrollmentRepository;

/**
 * Páginas renderizadas com o conteúdo do painel (#35), sem MySQL: o snapshot vem do
 * SQLite de teste e é entregue por uma fonte em memória.
 */
final class PanelContentTest extends TestCase
{
    /** @var list<EmailMessage> */
    private array $sent = [];

    public function testCoursePageShowsPanelPricesAndUnitOverrides(): void
    {
        $html = $this->app()->handle(new Request('GET', '/cursos/bacharel-livre-em-teologia'))->body;

        self::assertStringContainsString('Matrícula:</span> R$ 150,00', $html);
        self::assertStringContainsString('Mensalidade:</span> R$ 320,00 em 12x', $html);
        self::assertStringContainsString('Pagamento até o dia 10', $html);
        self::assertStringContainsString('Valores diferentes por unidade', $html);
        self::assertStringContainsString('Extensão Anápolis', $html);
        self::assertStringContainsString('R$ 280,00', $html);
        self::assertStringContainsString('Horário a confirmar com a secretaria', $html, 'Anápolis sem horário');
    }

    public function testCoursePageWithoutPanelPricesShowsConsultSecretary(): void
    {
        $html = $this->app(hidePrices: true)->handle(new Request('GET', '/cursos/bacharel-livre-em-teologia'))->body;

        self::assertStringContainsString('Consulte a secretaria', $html);
        self::assertStringNotContainsString('R$ ', $html);
    }

    public function testHeaderFooterAndJsonLdUsePanelContact(): void
    {
        $html = $this->app()->handle(new Request('GET', '/'))->body;

        self::assertStringContainsString('https://wa.me/5562999998888', $html);
        self::assertStringContainsString('(62) 99999-8888', $html);
        self::assertStringContainsString('secretaria@painel.org', $html);
        self::assertStringContainsString('https://www.instagram.com/painel', $html);
        self::assertStringContainsString('https://www.youtube.com/@painel', $html);
        self::assertStringContainsString('https://portal.exemplo.org/', $html);
        self::assertStringContainsString('Secretaria: Seg a qui, 19h–22h', $html);
        self::assertStringNotContainsString('wa.me/5562981631570', $html);
        self::assertStringContainsString('"telephone":"+5562999998888"', $html);
        self::assertStringContainsString('"name":"SETEBAN-GO — Extensão Anápolis"', $html);
        self::assertStringNotContainsString('Renovo', $html, 'Unidades fora do painel não aparecem');
    }

    public function testUnitsPageShowsPanelPhoto(): void
    {
        $html = $this->app()->handle(new Request('GET', '/o-seminario/unidades'))->body;

        self::assertStringContainsString('src="https://painel.exemplo.org/storage/seteban/unidades/sede.webp"', $html);
        self::assertStringContainsString('alt="Fachada da sede"', $html);
    }

    public function testCourseJsonLdUsesPanelUnitsAndSchedules(): void
    {
        $html = $this->app()->handle(new Request('GET', '/cursos/bacharel-livre-em-teologia'))->body;

        self::assertStringContainsString('"name":"Bacharel Livre em Teologia — Extensão Anápolis"', $html);
        self::assertStringContainsString('"byDay":["https://schema.org/Monday","https://schema.org/Tuesday","https://schema.org/Thursday"]', $html);
        self::assertStringNotContainsString('Bacharel Livre em Teologia — Extensão Renovo', $html);
    }

    public function testEnrollmentGoesToPanelInscricoesEmailAndRejectsUnitMissingFromPanel(): void
    {
        $session = new ArraySessionStore();
        $app = $this->app(session: $session);
        $token = (new CsrfToken($session))->token();
        $data = [
            '_token' => $token,
            'website' => '',
            'nome' => 'Lucas Ferreira',
            'email' => 'lucas@igreja.org.br',
            'whatsapp' => '(62) 98163-1570',
            'cidade_uf' => 'Goiânia/GO',
            'igreja' => 'IBN',
            'pastor' => '',
            'curso' => 'bacharel-livre-em-teologia',
            'modalidade' => 'Presencial',
            'unidade' => 'renovo',
            'observacoes' => '',
            'lgpd' => '1',
        ];

        $rejected = $app->handle(new Request('POST', '/matriculas', [], $data));
        self::assertSame(422, $rejected->statusCode, 'Renovo não está ativa no painel de teste');

        $data['_token'] = (new CsrfToken($session))->token();
        $data['unidade'] = 'anapolis';
        $accepted = $app->handle(new Request('POST', '/matriculas', [], $data));
        self::assertSame(303, $accepted->statusCode);
        self::assertSame('inscricoes@painel.org', $this->sent[0]->toEmail);
    }

    public function testContactFormGoesToPanelContactEmail(): void
    {
        $session = new ArraySessionStore();
        $app = $this->app(session: $session);
        $response = $app->handle(new Request('POST', '/contato', [], [
            '_token' => (new CsrfToken($session))->token(),
            'website' => '',
            'nome' => 'Maria Souza',
            'email' => 'maria@exemplo.org',
            'whatsapp' => '(62) 98888-7777',
            'assunto' => 'Informações',
            'mensagem' => 'Gostaria de saber mais sobre o curso.',
            'lgpd' => '1',
        ]));

        self::assertContains($response->statusCode, [200, 303]);
        self::assertNotEmpty($this->sent);
        self::assertSame('contato@painel.org', $this->sent[0]->toEmail);
    }

    private function app(bool $hidePrices = false, ?ArraySessionStore $session = null): Application
    {
        $pdo = PanelContentDatabase::create();
        if ($hidePrices) {
            $pdo->exec('UPDATE seteban_cursos SET exibir_valores_site = 0');
        }
        $snapshot = (new DatabaseContentReader($pdo, 'https://painel.exemplo.org/storage/seteban', new DateTimeImmutable('2026-12-10')))->snapshot();

        $content = new class ($snapshot) implements ContentSourceInterface {
            /** @param array<string, mixed> $snapshot */
            public function __construct(private readonly array $snapshot)
            {
            }

            public function units(): array
            {
                return $this->snapshot['unidades'];
            }

            public function courses(): array
            {
                return $this->snapshot['cursos'];
            }

            public function contact(): ?array
            {
                return $this->snapshot['contato'];
            }

            public function isFromPanel(): bool
            {
                return true;
            }
        };

        $this->sent = [];
        $mailer = new class ($this->sent) implements MailerInterface {
            /** @param list<EmailMessage> $sent */
            public function __construct(private array &$sent)
            {
            }

            public function send(EmailMessage $message): void
            {
                $this->sent[] = $message;
            }
        };

        $root = dirname(__DIR__, 2);

        return new Application(
            $root,
            Config::fromDirectory($root . '/config'),
            null,
            $session ?? new ArraySessionStore(),
            $mailer,
            new RecordingEnrollmentRepository(),
            null,
            $content,
        );
    }
}
