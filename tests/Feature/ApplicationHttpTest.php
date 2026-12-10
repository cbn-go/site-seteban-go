<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Seteban\Application;
use Seteban\Config\Config;
use Seteban\Http\Request;
use Seteban\View\ViewRendererInterface;

final class ApplicationHttpTest extends TestCase
{
    private string $projectRoot;

    protected function setUp(): void
    {
        $this->projectRoot = dirname(__DIR__, 2);
    }

    public function testHomeRouteRendersBladeWithSeoAndBrandAssets(): void
    {
        $app = Application::boot($this->projectRoot);
        $response = $app->handle(new Request('GET', '/'));

        self::assertSame(200, $response->statusCode);
        self::assertStringContainsString('<title>Seminário Teológico Batista Nacional em Goiás | SETEBAN-GO</title>', $response->body);
        self::assertStringContainsString('/assets/app.css', $response->body);
        self::assertStringContainsString('/brand/logo-horizontal.svg', $response->body);
        self::assertStringContainsString('Teologia ao seu alcance', $response->body);
    }

    public function testAllCanonicalSitemapRoutesReturn200(): void
    {
        $app = Application::boot($this->projectRoot);
        $routes = [
            '/',
            '/o-seminario',
            '/o-seminario/historia',
            '/o-seminario/declaracao-de-fe',
            '/o-seminario/diretoria',
            '/o-seminario/unidades',
            '/cursos',
            '/cursos/bacharel-livre-em-teologia',
            '/matriculas',
            '/blog',
            '/contato',
        ];

        foreach ($routes as $route) {
            $response = $app->handle(new Request('GET', $route));
            self::assertSame(200, $response->statusCode, "Falha na rota {$route}");
            self::assertStringContainsString('SETEBAN-GO', $response->body, "Título ausente na rota {$route}");
        }
    }

    public function testAliasRoutesRedirect301ToCanonicalSitemapRoutes(): void
    {
        $app = Application::boot($this->projectRoot);

        $sobre = $app->handle(new Request('GET', '/sobre'));
        self::assertSame(301, $sobre->statusCode);
        self::assertSame('/o-seminario', $sobre->headers['Location'] ?? null);

        $inscricao = $app->handle(new Request('GET', '/inscricao'));
        self::assertSame(301, $inscricao->statusCode);
        self::assertSame('/matriculas', $inscricao->headers['Location'] ?? null);
    }

    public function testLegacyNewsRoutesRedirect301ToBlog(): void
    {
        $app = Application::boot($this->projectRoot);

        $index = $app->handle(new Request('GET', '/noticias'));
        self::assertSame(301, $index->statusCode);
        self::assertSame('/blog', $index->headers['Location'] ?? null);

        $post = $app->handle(new Request('GET', '/noticias/aula-inaugural-2026'));
        self::assertSame(301, $post->statusCode);
        self::assertSame('/blog/aula-inaugural-2026', $post->headers['Location'] ?? null);

        $invalid = $app->handle(new Request('GET', '/noticias/INVALIDO!'));
        self::assertSame(404, $invalid->statusCode);
    }

    public function testBlogWithoutPanelShowsComingSoonAndUnknownPostIs404(): void
    {
        $app = Application::boot($this->projectRoot);

        $list = $app->handle(new Request('GET', '/blog'));
        self::assertSame(200, $list->statusCode);
        self::assertStringContainsString('Em breve novas postagens', $list->body);
        self::assertStringContainsString('<link rel="canonical" href="https://seteban.cbngo.org.br/blog">', $list->body);

        $post = $app->handle(new Request('GET', '/blog/aula-inaugural-2026'));
        self::assertSame(404, $post->statusCode);
    }

    public function testHeadRequestReturns200WithEmptyBody(): void
    {
        $app = Application::boot($this->projectRoot);
        $response = $app->handle(new Request('HEAD', '/'));

        self::assertSame(200, $response->statusCode);
        self::assertSame('', $response->body);
    }

    public function testUnsupportedHttpMethodReturns405WithAllowHeader(): void
    {
        $app = Application::boot($this->projectRoot);
        $response = $app->handle(new Request('POST', '/cursos'));

        self::assertSame(405, $response->statusCode);
        self::assertStringContainsString('GET', $response->headers['Allow'] ?? '');
    }

    public function testUnknownRouteAndInvalidSlugReturn404(): void
    {
        $app = Application::boot($this->projectRoot);

        $notFound = $app->handle(new Request('GET', '/rota-inexistente'));
        self::assertSame(404, $notFound->statusCode);
        self::assertStringContainsString('404', $notFound->body);

        $traversal = $app->handle(new Request('GET', '/blog/../../etc/passwd'));
        self::assertSame(404, $traversal->statusCode);

        $legacyTraversal = $app->handle(new Request('GET', '/noticias/../../etc/passwd'));
        self::assertSame(404, $legacyTraversal->statusCode);
    }

    public function testUnhandledExceptionReturns500WithoutLeakingDetailsWhenDebugDisabled(): void
    {
        $failingView = new class implements ViewRendererInterface {
            public function render(string $view, array $data = []): string
            {
                if ($view === 'errors.500') {
                    $detail = $data['error_detail'] ?? '';
                    return '<h1>500</h1>' . htmlspecialchars((string) $detail, ENT_QUOTES, 'UTF-8');
                }
                throw new RuntimeException('segredo-interno-nao-vazar');
            }
        };

        $prodConfig = new Config(['app' => ['name' => 'SETEBAN-GO', 'env' => 'production', 'debug' => false]]);
        $prodApp = new Application($this->projectRoot, $prodConfig, $failingView);
        $prodResponse = $prodApp->handle(new Request('GET', '/'));

        self::assertSame(500, $prodResponse->statusCode);
        self::assertStringNotContainsString('segredo-interno-nao-vazar', $prodResponse->body);

        $devConfig = new Config(['app' => ['name' => 'SETEBAN-GO', 'env' => 'local', 'debug' => true]]);
        $devApp = new Application($this->projectRoot, $devConfig, $failingView);
        $devResponse = $devApp->handle(new Request('GET', '/'));

        self::assertSame(500, $devResponse->statusCode);
        self::assertStringContainsString('segredo-interno-nao-vazar', $devResponse->body);
    }

    public function testPublicHtaccessAndHostingerConstraints(): void
    {
        $htaccessPath = $this->projectRoot . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . '.htaccess';
        self::assertFileExists($htaccessPath);

        $htaccess = file_get_contents($htaccessPath);
        self::assertIsString($htaccess);
        self::assertStringContainsString('RewriteEngine On', $htaccess);
        self::assertStringContainsString('Options -Indexes', $htaccess);
        self::assertStringContainsString('index.php', $htaccess);
        self::assertStringContainsString('RewriteCond %{HTTPS} !=on', $htaccess);
        self::assertStringContainsString('Strict-Transport-Security', $htaccess);
        self::assertStringContainsString('X-XSS-Protection', $htaccess);
        self::assertStringContainsString('composer\\.(?:json|lock)', $htaccess);
        self::assertStringContainsString('RewriteRule (^|/)\\. - [F,L]', $htaccess);

        // Nenhuma função bloqueada pela Hostinger em runtime web (src/ e public/)
        $forbiddenPattern = '/(?<![\w>$:])(exec|shell_exec|passthru|system|symlink|link)\s*\(/i';
        foreach (['src', 'public'] as $dir) {
            $fullDir = $this->projectRoot . DIRECTORY_SEPARATOR . $dir;
            self::assertDirectoryExists($fullDir);
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($fullDir));
            foreach ($iterator as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $code = file_get_contents($file->getPathname()) ?: '';
                    self::assertDoesNotMatchRegularExpression(
                        $forbiddenPattern,
                        $code,
                        "Função bloqueada na Hostinger encontrada em {$file->getPathname()}"
                    );
                }
            }
        }
    }
}
