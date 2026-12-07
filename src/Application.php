<?php

declare(strict_types=1);

namespace Seteban;

use Dotenv\Dotenv;
use RuntimeException;
use Seteban\Config\Config;
use Seteban\Content\SeoRepository;
use Seteban\Controllers\PageController;
use Seteban\Http\Request;
use Seteban\Http\Response;
use Seteban\Http\Router;
use Seteban\View\BladeRenderer;
use Seteban\View\ViewRendererInterface;
use Throwable;

final class Application
{
    private Config $config;
    private ViewRendererInterface $view;
    private SeoRepository $seo;
    private Router $router;

    public function __construct(
        private readonly string $basePath,
        ?Config $config = null,
        ?ViewRendererInterface $view = null,
    ) {
        $this->config = $config ?? Config::fromDirectory($this->path('config'));
        $debug = (bool) $this->config->get('app.debug', false);
        $this->view = $view ?? new BladeRenderer(
            $this->path('resources/views'),
            $this->path('storage/cache/views'),
            $debug,
        );
        $this->seo = new SeoRepository($this->basePath);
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
                return $request->method === 'HEAD' ? $notFound->withoutBody() : $notFound;
            }

            return $response;
        } catch (Throwable $e) {
            $debug = (bool) $this->config->get('app.debug', false);
            $detail = $debug
                ? sprintf('%s: %s (%s:%d)', $e::class, $e->getMessage(), $e->getFile(), $e->getLine())
                : null;

            try {
                $html = $this->view->render('errors.500', [
                    'meta' => [
                        'full_title' => 'Erro interno | SETEBAN-GO',
                        'description' => 'Ocorreu um erro inesperado ao processar a página.',
                    ],
                    'error_detail' => $detail,
                ]);
            } catch (Throwable) {
                $html = '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><title>Erro interno | SETEBAN-GO</title></head><body><h1>500 — Erro interno</h1><p>Não foi possível processar sua solicitação no momento.</p></body></html>';
            }

            $response = Response::html($html, 500);
            return $request->method === 'HEAD' ? $response->withoutBody() : $response;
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
        if ($class === PageController::class) {
            return new PageController($this->view, $this->seo, $this->config);
        }

        throw new RuntimeException("Controller não registrado: {$class}");
    }

    private function path(string $relative): string
    {
        return rtrim($this->basePath, '/\\') . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relative);
    }
}
