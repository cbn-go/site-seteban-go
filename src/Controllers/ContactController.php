<?php

declare(strict_types=1);

namespace Seteban\Controllers;

use Seteban\Config\Config;
use Seteban\Content\SeoRepository;
use Seteban\Content\UnitRepository;
use Seteban\Forms\ContactValidator;
use Seteban\Forms\EnrollmentValidator;
use Seteban\Http\Request;
use Seteban\Http\Response;
use Seteban\Mail\ContactEmailBuilder;
use Seteban\Mail\MailerException;
use Seteban\Mail\MailerInterface;
use Seteban\Security\CsrfToken;
use Seteban\Security\SessionStoreInterface;
use Seteban\View\Navigation;
use Seteban\View\ViewRendererInterface;

final class ContactController
{
    private const FLASH_KEY = 'contact_confirmation';

    public function __construct(
        private readonly ViewRendererInterface $view,
        private readonly SeoRepository $seo,
        private readonly UnitRepository $units,
        private readonly Config $config,
        private readonly SessionStoreInterface $session,
        private readonly CsrfToken $csrf,
        private readonly MailerInterface $mailer,
    ) {
    }

    public function show(Request $request): Response
    {
        $confirmation = $this->session->pull(self::FLASH_KEY);
        if ($confirmation === null && $request->query('enviado') === '1') {
            $confirmation = ['nome' => ''];
        }

        return $this->renderPage(
            status: 200,
            old: ['assunto' => 'Matrículas'],
            errors: [],
            confirmation: is_array($confirmation) ? $confirmation : null,
        );
    }

    public function submit(Request $request): Response
    {
        $post = $request->post;
        $submittedToken = isset($post['_token']) && is_string($post['_token']) ? $post['_token'] : null;

        if (!$this->csrf->verify($submittedToken)) {
            return $this->renderPage(
                status: 403,
                old: $this->extractSafeOld($post),
                errors: [],
                confirmation: null,
                generalError: 'Sua sessão expirou ou o token de segurança é inválido. Tente enviar sua mensagem novamente.',
            );
        }

        $validator = new ContactValidator();
        $result = $validator->validate($post);

        if ($result->isSpam) {
            $this->csrf->rotate();
            return Response::redirect('/contato?enviado=1#confirmacao', 303);
        }

        if (!$result->valid) {
            return $this->renderPage(
                status: 422,
                old: $result->data,
                errors: $result->errors,
                confirmation: null,
            );
        }

        $site = $this->seo->siteConfig();
        // Ordem: e-mail de destino cadastrado no painel (#150) → MAIL_TO_SECRETARIA → config.json.
        $secretariaEmail = (string) ($site['contato']['email_contato'] ?? $this->config->get(
            'mail.secretaria_address',
            $site['contato']['email'] ?? 'secretaria@setebango.com.br'
        ));

        $builder = new ContactEmailBuilder();
        try {
            $this->mailer->send($builder->forSecretaria($secretariaEmail, $result->data));
        } catch (MailerException) {
            return $this->renderPage(
                status: 503,
                old: $result->data,
                errors: [],
                confirmation: null,
                generalError: 'Não foi possível enviar sua mensagem por e-mail no momento. Fale diretamente com a secretaria pelo WhatsApp.',
            );
        }

        $this->session->set(self::FLASH_KEY, ['nome' => $result->data['nome']]);
        $this->csrf->rotate();

        return Response::redirect('/contato?enviado=1#confirmacao', 303);
    }

    /**
     * @param array<string, string>     $old
     * @param array<string, string>     $errors
     * @param array<string, mixed>|null $confirmation
     */
    private function renderPage(
        int $status,
        array $old,
        array $errors,
        ?array $confirmation,
        ?string $generalError = null,
    ): Response {
        $route = '/contato';
        $site = $this->seo->siteConfig();
        $meta = $this->seo->pageForRoute($route) ?? [
            'full_title' => 'Contato e localização | SETEBAN-GO',
            'description' => 'Fale com o SETEBAN-GO.',
            'robots' => 'index, follow',
        ];

        $allUnits = [];
        foreach ($this->units->all() as $u) {
            $u['horario_formatado'] = UnitRepository::formatSchedule($u);
            $allUnits[] = $u;
        }

        $html = $this->view->render('pages.contato', [
            'meta' => array_merge(['robots' => 'index, follow'], $meta),
            'jsonLdBlocks' => $this->seo->encodedJsonLdForRoute($route),
            'site' => $site,
            'app' => $this->config->get('app', []),
            'navItems' => Navigation::primaryItemsForPath($route),
            'headquarters' => $this->units->headquarters(),
            'anapolis' => $this->units->bySlug('anapolis'),
            'currentPath' => $route,
            'units' => $allUnits,
            'csrfToken' => $this->csrf->token(),
            'old' => $old,
            'errors' => $errors,
            'confirmation' => $confirmation,
            'generalError' => $generalError,
        ]);

        return Response::html($html, $status);
    }

    /**
     * @param array<string, mixed> $post
     * @return array<string, string>
     */
    private function extractSafeOld(array $post): array
    {
        $old = [];
        foreach (['nome', 'email', 'whatsapp', 'assunto', 'lgpd'] as $f) {
            $old[$f] = EnrollmentValidator::cleanSingleLine($post[$f] ?? '');
        }
        $old['mensagem'] = EnrollmentValidator::cleanMultiLine($post['mensagem'] ?? '');

        return $old;
    }
}
