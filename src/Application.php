<?php

declare(strict_types=1);

namespace Seteban;

use Dotenv\Dotenv;
use PDO;
use RuntimeException;
use Seteban\Config\Config;
use Seteban\Content\Blog\BlogRepository;
use Seteban\Content\Blog\PreviewSigner;
use Seteban\Content\CourseRepository;
use Seteban\Content\MarkdownDocumentRepository;
use Seteban\Content\SeoRepository;
use Seteban\Content\Source\CachedDatabaseContentSource;
use Seteban\Content\Source\ContentSourceInterface;
use Seteban\Content\Source\ContentSourceLogger;
use Seteban\Content\Source\DatabaseContentReader;
use Seteban\Content\Source\FileContentSource;
use Seteban\Content\UnitRepository;
use Seteban\Controllers\BlogController;
use Seteban\Controllers\ContactController;
use Seteban\Controllers\EnrollmentController;
use Seteban\Controllers\PageController;
use Seteban\Controllers\SystemController;
use Seteban\Database\MysqlPdo;
use Seteban\Http\Request;
use Seteban\Http\Response;
use Seteban\Http\Router;
use Seteban\Mail\LogMailerTransport;
use Seteban\Mail\MailerInterface;
use Seteban\Mail\PhpMailerTransport;
use Seteban\Repositories\EnrollmentRepositoryInterface;
use Seteban\Repositories\EnrollmentStoreLogger;
use Seteban\Repositories\LazyPdoEnrollmentRepository;
use Seteban\Repositories\NullEnrollmentRepository;
use Seteban\Security\CsrfToken;
use Seteban\Security\NativeSessionStore;
use Seteban\Security\SessionStoreInterface;
use Seteban\View\BladeRenderer;
use Seteban\View\Navigation;
use Seteban\View\ViewRendererInterface;
use Throwable;

final class Application
{
    private Config $config;
    private ViewRendererInterface $view;
    private SeoRepository $seo;
    private UnitRepository $units;
    private CourseRepository $courses;
    private MarkdownDocumentRepository $docs;
    private BlogRepository $blog;
    private SessionStoreInterface $session;
    private CsrfToken $csrf;
    private MailerInterface $mailer;
    private EnrollmentRepositoryInterface $enrollments;
    private EnrollmentStoreLogger $enrollmentLogger;
    private Router $router;

    public function __construct(
        private readonly string $basePath,
        ?Config $config = null,
        ?ViewRendererInterface $view = null,
        ?SessionStoreInterface $session = null,
        ?MailerInterface $mailer = null,
        ?EnrollmentRepositoryInterface $enrollments = null,
        ?EnrollmentStoreLogger $enrollmentLogger = null,
        ?ContentSourceInterface $content = null,
    ) {
        $this->config = $config ?? Config::fromDirectory($this->path('config'));
        $debug = (bool) $this->config->get('app.debug', false);
        $this->view = $view ?? new BladeRenderer(
            $this->path('resources/views'),
            $this->path('storage/cache/views'),
            $debug,
            $this->assetRoot(),
        );
        $content ??= $this->createContentSource();
        $this->seo = new SeoRepository($this->basePath, $content);
        $this->units = new UnitRepository($this->basePath, $content);
        $this->courses = new CourseRepository($this->basePath, $content);
        $this->docs = new MarkdownDocumentRepository($this->basePath);
        $this->blog = new BlogRepository($content);
        $this->session = $session ?? new NativeSessionStore();
        $this->csrf = new CsrfToken($this->session);
        $this->mailer = $mailer ?? $this->createDefaultMailer();
        $this->enrollments = $enrollments ?? $this->createDefaultEnrollmentRepository();
        $this->enrollmentLogger = $enrollmentLogger ?? new EnrollmentStoreLogger(
            $this->path('storage/logs/enrollment.log')
        );
        $this->router = new Router();

        $this->registerRoutes();
    }

    public static function boot(string $basePath): self
    {
        if (is_file($basePath . DIRECTORY_SEPARATOR . '.env')) {
            Dotenv::createImmutable($basePath)->safeLoad();
        }

        $app = new self($basePath);
        $timezone = (string) $app->config->get('app.timezone', 'America/Sao_Paulo');
        date_default_timezone_set($timezone);

        return $app;
    }

    public function handle(Request $request): Response
    {
        try {
            $response = $this->router->dispatch($request, function (callable|array $handler, Request $req): Response {
                if (is_array($handler)) {
                    [$class, $method] = $handler;
                    $controller = $this->makeController($class);
                    return $controller->{$method}($req);
                }

                return $handler($req);
            });

            if ($response->statusCode === 404 && $response->body === 'Página não encontrada.') {
                $notFound = $this->makeController(PageController::class)->notFound($request);
                $response = $request->method === 'HEAD' ? $notFound->withoutBody() : $notFound;
            }

            return $this->applyEnvironmentHeaders($response);
        } catch (Throwable $e) {
            $debug = (bool) $this->config->get('app.debug', false);
            $detail = $debug
                ? sprintf('%s: %s (%s:%d)', $e::class, $e->getMessage(), $e->getFile(), $e->getLine())
                : null;

            try {
                $site = $this->safeLoadSiteConfig();
                $html = $this->view->render('errors.500', [
                    'meta' => [
                        'full_title' => 'Erro interno | SETEBAN-GO',
                        'description' => 'Ocorreu um erro inesperado ao processar a página.',
                        'robots' => 'noindex, follow',
                    ],
                    'jsonLdBlocks' => [],
                    'site' => $site,
                    'app' => $this->config->get('app', []),
                    'navItems' => Navigation::primaryItemsForPath(''),
                    'headquarters' => $this->safeLoadUnit('sede'),
                    'extensions' => $this->safeLoadExtensions(),
                    'currentPath' => $request->path,
                    'error_detail' => $detail,
                ]);
            } catch (Throwable) {
                $html = '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><title>Erro interno | SETEBAN-GO</title></head><body><h1>500 — Erro interno</h1><p>Não foi possível processar sua solicitação no momento.</p></body></html>';
            }

            $response = Response::html($html, 500);
            $response = $request->method === 'HEAD' ? $response->withoutBody() : $response;

            return $this->applyEnvironmentHeaders($response);
        }
    }

    public function config(): Config
    {
        return $this->config;
    }

    private function registerRoutes(): void
    {
        $routesFile = $this->path('config/routes.php');
        if (!is_file($routesFile)) {
            throw new RuntimeException("Arquivo de rotas não encontrado: {$routesFile}");
        }

        $registrar = require $routesFile;
        if (is_callable($registrar)) {
            $registrar($this->router);
        }
    }

    private function makeController(string $class): object
    {
        return match ($class) {
            PageController::class => $this->pageController(),
            BlogController::class => new BlogController(
                $this->view,
                $this->seo,
                $this->blog,
                $this->pageController(),
                new PreviewSigner((string) $this->config->get('database.blog_preview_secret', '')),
            ),
            EnrollmentController::class => new EnrollmentController(
                $this->view,
                $this->seo,
                $this->units,
                $this->courses,
                $this->config,
                $this->session,
                $this->csrf,
                $this->mailer,
                $this->enrollments,
                $this->enrollmentLogger,
            ),
            ContactController::class => new ContactController($this->view, $this->seo, $this->units, $this->config, $this->session, $this->csrf, $this->mailer),
            SystemController::class => new SystemController($this->config, $this->seo, $this->courses, $this->blog),
            default => throw new RuntimeException("Controller não registrado: {$class}"),
        };
    }

    private function pageController(): PageController
    {
        return new PageController($this->view, $this->seo, $this->units, $this->courses, $this->docs, $this->config, $this->blog);
    }

    private function applyEnvironmentHeaders(Response $response): Response
    {
        $env = strtolower((string) $this->config->get('app.env', 'production'));
        if ($env === 'staging') {
            return $response->withHeader('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }

    private function createDefaultMailer(): MailerInterface
    {
        $driver = strtolower((string) $this->config->get('mail.mailer', 'smtp'));
        $env = strtolower((string) $this->config->get('app.env', 'production'));
        $username = (string) $this->config->get('mail.username', '');

        if ($driver === 'log' || ($env === 'local' && $username === '')) {
            return new LogMailerTransport($this->path('storage/logs/mail.log'));
        }

        /** @var array<string, mixed> $mailConfig */
        $mailConfig = $this->config->get('mail', []);

        return new PhpMailerTransport($mailConfig);
    }

    private function createDefaultEnrollmentRepository(): EnrollmentRepositoryInterface
    {
        $enabled = (bool) $this->config->get('database.enrollment_store_enabled', false);
        $database = trim((string) $this->config->get('database.database', ''));
        $username = trim((string) $this->config->get('database.username', ''));

        if (!$enabled || $database === '' || $username === '') {
            return new NullEnrollmentRepository();
        }

        return new LazyPdoEnrollmentRepository([
            'host' => (string) $this->config->get('database.host', '127.0.0.1'),
            'port' => (int) $this->config->get('database.port', 3306),
            'database' => $database,
            'username' => $username,
            'password' => (string) $this->config->get('database.password', ''),
            'ssl_ca' => (string) $this->config->get('database.ssl_ca', ''),
        ]);
    }

    /**
     * `CONTENT_SOURCE=database` lê unidades, cursos, valores e contato do painel
     * (usuário MySQL só SELECT), com cache e contingência nos JSON do repositório (#35).
     */
    private function createContentSource(): ContentSourceInterface
    {
        $files = new FileContentSource($this->basePath);
        $source = strtolower((string) $this->config->get('database.content_source', 'files'));
        if ($source !== 'database') {
            return $files;
        }

        $logger = new ContentSourceLogger($this->path('storage/logs/content.log'));
        /** @var array<string, mixed> $read */
        $read = (array) $this->config->get('database.read', []);
        $database = trim((string) ($read['database'] ?? ''));
        $username = trim((string) ($read['username'] ?? ''));
        if ($database === '' || $username === '') {
            $logger->warning('content_source_misconfigured', 'CONTENT_SOURCE=database sem DB_READ_USERNAME/DB_DATABASE; usando os JSON do repositório.');

            return $files;
        }

        $mediaUrl = (string) $this->config->get('database.content_media_url', '');
        $pdoFactory = static function () use ($read, $database, $username): PDO {
            return MysqlPdo::connect([
                'host' => (string) ($read['host'] ?? '127.0.0.1'),
                'port' => (int) ($read['port'] ?? 3306),
                'database' => $database,
                'username' => $username,
                'password' => (string) ($read['password'] ?? ''),
                'ssl_ca' => (string) ($read['ssl_ca'] ?? ''),
            ], [
                PDO::ATTR_TIMEOUT => 2,
            ]);
        };

        return new CachedDatabaseContentSource(
            $pdoFactory,
            static fn (PDO $pdo): DatabaseContentReader => new DatabaseContentReader($pdo, $mediaUrl),
            $this->path('storage/cache/conteudo/snapshot.json'),
            max(0, (int) $this->config->get('database.content_cache_ttl', 300)),
            $files,
            $logger,
        );
    }

    /** @return array<string, mixed> */
    private function safeLoadSiteConfig(): array
    {
        try {
            return $this->seo->siteConfig();
        } catch (Throwable) {
            return [];
        }
    }

    /** @return array<string, mixed>|null */
    /** @return list<array<string, mixed>> */
    private function safeLoadExtensions(): array
    {
        try {
            return $this->units->extensions();
        } catch (Throwable) {
            return [];
        }
    }

    private function safeLoadUnit(string $slug): ?array
    {
        try {
            return $this->units->bySlug($slug);
        } catch (Throwable) {
            return null;
        }
    }

    private function path(string $relative): string
    {
        return rtrim($this->basePath, '/\\') . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relative);
    }

    /**
     * No repositório os arquivos públicos ficam em public/.
     * Na Hostinger o deploy copia public/ para public_html/ e não envia public/.
     */
    private function assetRoot(): string
    {
        $publicHtml = $this->path('public_html');
        if (is_dir($publicHtml . DIRECTORY_SEPARATOR . 'assets')) {
            return $publicHtml;
        }

        return $this->path('public');
    }
}
