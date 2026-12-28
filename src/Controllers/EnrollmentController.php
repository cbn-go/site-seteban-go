<?php

declare(strict_types=1);

namespace Seteban\Controllers;

use Seteban\Config\Config;
use Seteban\Content\CourseOffer;
use Seteban\Content\CourseRepository;
use Seteban\Content\SeoRepository;
use Seteban\Content\UnitRepository;
use Seteban\Forms\EnrollmentValidator;
use Seteban\Http\Request;
use Seteban\Http\Response;
use Seteban\Mail\EnrollmentEmailBuilder;
use Seteban\Mail\MailerException;
use Seteban\Mail\MailerInterface;
use Seteban\Repositories\EnrollmentRepositoryInterface;
use Seteban\Repositories\EnrollmentStoreException;
use Seteban\Repositories\EnrollmentStoreLogger;
use Seteban\Security\CsrfToken;
use Seteban\Security\SessionStoreInterface;
use Seteban\Services\WhatsAppLinkBuilder;
use Seteban\View\Navigation;
use Seteban\View\ViewRendererInterface;
use Seteban\View\WhatsApp;

final class EnrollmentController
{
    private const FLASH_KEY = 'enrollment_confirmation';

    public function __construct(
        private readonly ViewRendererInterface $view,
        private readonly SeoRepository $seo,
        private readonly UnitRepository $units,
        private readonly CourseRepository $courses,
        private readonly Config $config,
        private readonly SessionStoreInterface $session,
        private readonly CsrfToken $csrf,
        private readonly MailerInterface $mailer,
        private readonly EnrollmentRepositoryInterface $enrollments,
        private readonly EnrollmentStoreLogger $enrollmentLogger,
    ) {
    }

    public function show(Request $request): Response
    {
        $confirmation = $this->session->pull(self::FLASH_KEY);
        if ($confirmation === null && $request->query('enviado') === '1') {
            $site = $this->seo->siteConfig();
            $waDigits = preg_replace('/\D+/', '', (string) ($site['contato']['whatsapp_e164'] ?? '5562981631570')) ?? '5562981631570';
            $confirmation = [
                'nome' => '',
                'curso' => 'Bacharel Livre em Teologia',
                'modalidade' => '',
                'unidade' => '',
                'whatsapp_url' => WhatsApp::url($waDigits, WhatsApp::ENROLLMENT_MESSAGE),
            ];
        }

        $selectedCourse = (string) $request->query('curso', 'bacharel-livre-em-teologia');
        if ($this->courses->bySlug($selectedCourse) === null) {
            $selectedCourse = 'bacharel-livre-em-teologia';
        }

        $selectedCourseData = $this->courses->bySlug($selectedCourse);
        $selectedModality = 'Presencial';
        $selectedUnit = (string) $request->query('unidade', '');
        if (
            $selectedUnit !== ''
            && ($selectedCourseData === null || !CourseOffer::allowsUnit($selectedCourseData, $selectedModality, $selectedUnit))
        ) {
            $selectedUnit = '';
        }

        $old = [
            'curso' => $selectedCourse,
            'modalidade' => $selectedModality,
            'unidade' => $selectedUnit,
        ];

        return $this->renderPage(
            status: 200,
            old: $old,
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
                generalError: 'Sua sessão expirou ou o token de segurança é inválido. Confira os dados e tente enviar novamente.',
            );
        }

        $validCourseSlugs = array_values(array_map(
            static fn (array $c): string => (string) ($c['slug'] ?? ''),
            $this->courses->all()
        ));
        $validUnitSlugs = array_values(array_map(
            static fn (array $u): string => (string) ($u['slug'] ?? ''),
            $this->units->all()
        ));

        $validator = new EnrollmentValidator($validCourseSlugs, $validUnitSlugs);
        $result = $validator->validate($post);

        if ($result->isSpam) {
            $this->csrf->rotate();
            return Response::redirect('/matriculas?enviado=1#confirmacao', 303);
        }

        if (!$result->valid) {
            return $this->renderPage(
                status: 422,
                old: $result->data,
                errors: $result->errors,
                confirmation: null,
            );
        }

        $course = $this->courses->bySlug($result->data['curso']);
        if ($course === null || !CourseOffer::offersModality($course, $result->data['modalidade'])) {
            return $this->renderPage(
                status: 422,
                old: $result->data,
                errors: ['modalidade' => 'Selecione uma modalidade oferecida neste curso.'],
                confirmation: null,
            );
        }

        if (!CourseOffer::allowsUnit($course, $result->data['modalidade'], $result->data['unidade'])) {
            return $this->renderPage(
                status: 422,
                old: $result->data,
                errors: ['unidade' => 'Selecione uma unidade em que este curso é oferecido.'],
                confirmation: null,
            );
        }

        $unit = $result->data['unidade'] !== '' ? $this->units->bySlug($result->data['unidade']) : null;
        $courseName = (string) ($course['nome'] ?? $result->data['curso']);
        $unitName = $unit !== null ? (string) ($unit['nome'] ?? $result->data['unidade']) : 'EAD';

        $site = $this->seo->siteConfig();
        $secretariaPhone = (string) ($site['contato']['whatsapp_e164'] ?? '+5562981631570');
        // Ordem: e-mail de destino cadastrado no painel (#150) → MAIL_TO_SECRETARIA → config.json.
        $secretariaEmail = (string) ($site['contato']['email_inscricoes'] ?? $this->config->get(
            'mail.secretaria_address',
            $site['contato']['email'] ?? 'secretaria@setebango.com.br'
        ));
        $cnpj = (string) ($site['cnpj'] ?? '86.919.412/0001-45');

        $whatsappUrl = WhatsAppLinkBuilder::forEnrollment($secretariaPhone, $result->data, $courseName, $unitName);

        try {
            $this->enrollments->store($result->data);
        } catch (EnrollmentStoreException $e) {
            // Falha de banco não bloqueia e-mail nem WhatsApp (issue #31).
            $this->enrollmentLogger->logFailure($e);
        }

        $builder = new EnrollmentEmailBuilder();

        try {
            $this->mailer->send($builder->forSecretaria($secretariaEmail, $result->data, $courseName, $unitName));
            $this->mailer->send($builder->forCandidate($result->data, $courseName, $unitName, $whatsappUrl, $cnpj));
        } catch (MailerException) {
            return $this->renderPage(
                status: 503,
                old: $result->data,
                errors: [],
                confirmation: null,
                generalError: 'Não foi possível enviar o e-mail de notificação no momento. Você não perdeu seus dados: clique no botão abaixo para concluir sua pré-inscrição diretamente pelo WhatsApp da secretaria.',
                fallbackWhatsappUrl: $whatsappUrl,
            );
        }

        $this->session->set(self::FLASH_KEY, [
            'nome' => $result->data['nome'],
            'curso' => $courseName,
            'modalidade' => $result->data['modalidade'],
            'unidade' => $unitName,
            'whatsapp_url' => $whatsappUrl,
        ]);
        $this->csrf->rotate();

        return Response::redirect('/matriculas?enviado=1#confirmacao', 303);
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
        ?string $fallbackWhatsappUrl = null,
    ): Response {
        $route = '/matriculas';
        $site = $this->seo->siteConfig();
        $meta = $this->seo->pageForRoute($route) ?? [
            'full_title' => 'Matrículas e pré-inscrição | SETEBAN-GO',
            'description' => 'Faça sua pré-inscrição no SETEBAN-GO.',
            'robots' => 'index, follow',
        ];

        $allUnits = [];
        foreach ($this->units->all() as $u) {
            $u['horario_formatado'] = UnitRepository::formatSchedule($u);
            $allUnits[] = $u;
        }

        $courseSlug = (string) ($old['curso'] ?? 'bacharel-livre-em-teologia');
        $course = $this->courses->bySlug($courseSlug) ?? ($this->courses->all()[0] ?? null);
        $enrollmentModalities = is_array($course) ? CourseOffer::modalities($course) : ['Presencial'];
        $selectedModality = (string) ($old['modalidade'] ?? 'Presencial');
        if ($selectedModality === '' || !in_array($selectedModality, $enrollmentModalities, true)) {
            $selectedModality = $enrollmentModalities[0] ?? 'Presencial';
            $old['modalidade'] = $selectedModality;
        }
        $unitRequired = CourseOffer::requiresUnit($selectedModality);
        $allowedUnits = $unitRequired && is_array($course) ? CourseOffer::unitSlugs($course) : [];
        $enrollmentUnits = array_values(array_filter(
            $allUnits,
            static fn (array $unit): bool => in_array((string) ($unit['slug'] ?? ''), $allowedUnits, true),
        ));

        $bacharel = $this->courses->bySlug(CourseOffer::BACHAREL) ?? ($this->courses->all()[0] ?? null);
        $investmentSlugs = is_array($bacharel) ? CourseOffer::unitSlugs($bacharel) : ['sede'];
        $investmentUnits = array_values(array_filter(
            $allUnits,
            static fn (array $unit): bool => in_array((string) ($unit['slug'] ?? ''), $investmentSlugs, true),
        ));

        $offerCourses = [];
        foreach ($this->courses->all() as $offerCourse) {
            $slug = (string) ($offerCourse['slug'] ?? '');
            if ($slug === '') {
                continue;
            }
            $offerCourses[$slug] = [
                'modalities' => CourseOffer::modalities($offerCourse),
                'units' => CourseOffer::unitSlugs($offerCourse),
            ];
        }
        $offerUnits = [];
        foreach ($allUnits as $unit) {
            $slug = (string) ($unit['slug'] ?? '');
            if ($slug === '') {
                continue;
            }
            $offerUnits[$slug] = [
                'nome' => (string) ($unit['nome'] ?? $slug),
                'horario' => (string) ($unit['horario_formatado'] ?? ''),
            ];
        }

        $html = $this->view->render('pages.matriculas', [
            'meta' => array_merge(['robots' => 'index, follow'], $meta),
            'jsonLdBlocks' => $this->seo->encodedJsonLdForRoute($route),
            'site' => $site,
            'app' => $this->config->get('app', []),
            'navItems' => Navigation::primaryItemsForPath($route),
            'headquarters' => $this->units->headquarters(),
            'extensions' => $this->units->extensions(),
            'currentPath' => $route,
            'courses' => $this->courses->all(),
            'units' => $allUnits,
            'enrollmentUnits' => $enrollmentUnits,
            'enrollmentModalities' => $enrollmentModalities,
            'unitRequired' => $unitRequired,
            'investmentCourse' => $bacharel,
            'investmentUnits' => $investmentUnits,
            'enrollmentOffer' => [
                'courses' => $offerCourses,
                'units' => $offerUnits,
            ],
            'csrfToken' => $this->csrf->token(),
            'old' => $old,
            'errors' => $errors,
            'confirmation' => $confirmation,
            'generalError' => $generalError,
            'fallbackWhatsappUrl' => $fallbackWhatsappUrl,
        ]);

        return Response::html($html, $status);
    }

    /**
     * @param array<string, mixed> $post
     * @return array<string, string>
     */
    private function extractSafeOld(array $post): array
    {
        $fields = ['nome', 'email', 'whatsapp', 'cidade_uf', 'igreja', 'pastor', 'curso', 'modalidade', 'unidade', 'lgpd'];
        $old = [];
        foreach ($fields as $f) {
            $old[$f] = EnrollmentValidator::cleanSingleLine($post[$f] ?? '');
        }
        $old['observacoes'] = EnrollmentValidator::cleanMultiLine($post['observacoes'] ?? '');

        return $old;
    }

}
