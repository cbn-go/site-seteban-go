<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;
use Seteban\Application;
use Seteban\Http\Request;

final class LayoutMasterTest extends TestCase
{
    private string $projectRoot;

    protected function setUp(): void
    {
        $this->projectRoot = dirname(__DIR__, 2);
    }

    public function testAppMasterLayoutReplacesProvisionalBaseLayout(): void
    {
        self::assertFileExists($this->projectRoot . '/resources/views/layouts/app.blade.php');
        self::assertFileExists($this->projectRoot . '/resources/views/partials/header.blade.php');
        self::assertFileExists($this->projectRoot . '/resources/views/partials/footer.blade.php');
        self::assertFileExists($this->projectRoot . '/resources/views/partials/whatsapp-float.blade.php');
        self::assertFileDoesNotExist($this->projectRoot . '/resources/views/layouts/base.blade.php');
    }

    public function testHomeRendersCompleteMasterLayoutHeaderFooterAndJsonLd(): void
    {
        $app = Application::boot($this->projectRoot);
        $response = $app->handle(new Request('GET', '/'));
        $html = $response->body;

        self::assertSame(200, $response->statusCode);

        // Estrutura semântica, fontes e assets
        self::assertStringContainsString('<html lang="pt-BR">', $html);
        self::assertStringContainsString('href="#conteudo"', $html);
        self::assertStringContainsString('class="skip-link"', $html);
        self::assertStringContainsString('<main id="conteudo"', $html);
        self::assertStringContainsString('/fonts/montserrat-latin-variable.woff2', $html);
        self::assertStringContainsString('/assets/app.css?v=' . filemtime($this->projectRoot . '/public/assets/app.css'), $html);
        self::assertStringContainsString('/assets/app.js?v=' . filemtime($this->projectRoot . '/public/assets/app.js'), $html);
        self::assertStringContainsString('defer', $html);

        // Barra institucional + Header responsivo
        self::assertStringContainsString('class="utility-bar"', $html);
        self::assertStringContainsString('(62) 98163-1570', $html);
        self::assertStringContainsString('secretaria@setebango.com.br', $html);
        self::assertStringContainsString('19h–22h', $html);
        self::assertStringContainsString('Inscrições abertas', $html);
        self::assertStringContainsString('/brand/logo-horizontal.svg', $html);
        self::assertStringContainsString('data-menu-button', $html);
        self::assertStringContainsString('aria-controls="menu-principal"', $html);
        self::assertStringContainsString('aria-expanded="false"', $html);
        self::assertStringContainsString('href="/matriculas#inscricao"', $html);
        self::assertStringContainsString('https://setebango.edumax.net.br/adm/', $html);
        self::assertStringContainsString('(abre em nova aba)', $html);

        // Item ativo no menu (somente Início)
        self::assertMatchesRegularExpression('/href="\/"[^>]*aria-current="page"/', $html);
        self::assertSame(1, substr_count($html, 'aria-current="page"'));

        // Rodapé institucional completo (sem placeholders do protótipo)
        self::assertStringContainsString('/brand/logo-horizontal-branco.svg', $html);
        self::assertStringContainsString('/brand/simbolo.svg', $html);
        self::assertStringContainsString('2 Timóteo 2.2', $html);
        self::assertStringContainsString('86.919.412/0001-45', $html);
        self::assertStringContainsString('Av. Independência, nº 4565', $html);
        self::assertStringContainsString('Renovo e Filadélfia — Goiânia/GO', $html);
        self::assertStringNotContainsString('Anápolis', $html);
        self::assertStringContainsString('https://cbngo.org.br', $html);
        self::assertStringContainsString('https://www.instagram.com/seteban_go', $html);
        self::assertStringContainsString('https://www.facebook.com/setebango', $html);
        self::assertStringNotContainsString('unsplash.com', $html);
        self::assertStringNotContainsString('Protótipo ·', $html);

        // Botão flutuante WhatsApp
        self::assertStringContainsString('btn-whatsapp-float', $html);
        self::assertStringContainsString('https://wa.me/5562981631570', $html);

        // JSON-LD válido injetado no <head>
        $blocks = $this->extractJsonLdBlocks($html);
        self::assertSame(['WebSite', 'EducationalOrganization'], array_column($blocks, '@type'));
    }

    public function testSubrouteMarksParentNavItemActiveAndInjectsCourseJsonLd(): void
    {
        $app = Application::boot($this->projectRoot);
        $response = $app->handle(new Request('GET', '/cursos/bacharel-livre-em-teologia'));
        $html = $response->body;

        self::assertSame(200, $response->statusCode);
        preg_match('/<nav[^>]*id="menu-principal"[^>]*>.*?<\/nav>/s', $html, $navMatch);
        self::assertNotEmpty($navMatch[0] ?? '', 'Menu principal não encontrado.');
        self::assertMatchesRegularExpression('/href="\/cursos"[^>]*aria-current="page"/', $navMatch[0]);
        self::assertSame(1, substr_count($navMatch[0], 'aria-current="page"'));

        $blocks = $this->extractJsonLdBlocks($html);
        self::assertSame(['BreadcrumbList', 'Course'], array_column($blocks, '@type'));
    }

    public function testNotFoundPageRendersMasterLayoutWithNoindexAndNoActiveNavItem(): void
    {
        $app = Application::boot($this->projectRoot);
        $response = $app->handle(new Request('GET', '/rota-inexistente'));
        $html = $response->body;

        self::assertSame(404, $response->statusCode);
        self::assertStringContainsString('<meta name="robots" content="noindex, follow">', $html);
        self::assertStringContainsString('data-menu-button', $html);
        self::assertStringContainsString('/brand/logo-horizontal-branco.svg', $html);
        self::assertSame(0, substr_count($html, 'aria-current="page"'));
    }

    public function testAssetVersionUsesPublicHtmlWhenHostingerDocumentRootExists(): void
    {
        $publicHtmlAssets = $this->projectRoot . '/public_html/assets';
        mkdir($publicHtmlAssets, 0755, true);
        $js = $publicHtmlAssets . '/app.js';
        $css = $publicHtmlAssets . '/app.css';
        copy($this->projectRoot . '/public/assets/app.js', $js);
        copy($this->projectRoot . '/public/assets/app.css', $css);
        touch($js, 1700000001);
        touch($css, 1700000002);

        try {
            $app = Application::boot($this->projectRoot);
            $html = $app->handle(new Request('GET', '/'))->body;
            self::assertStringContainsString('/assets/app.js?v=1700000001', $html);
            self::assertStringContainsString('/assets/app.css?v=1700000002', $html);
        } finally {
            @unlink($js);
            @unlink($css);
            @rmdir($publicHtmlAssets);
            @rmdir($this->projectRoot . '/public_html');
        }
    }

    public function testLightweightMobileMenuScriptExistsAndIsDependencyFree(): void
    {
        $jsPath = $this->projectRoot . '/public/assets/app.js';
        self::assertFileExists($jsPath);

        $js = file_get_contents($jsPath);
        self::assertIsString($js);
        self::assertStringContainsString('data-menu-button', $js);
        self::assertStringContainsString('menu-principal', $js);
        self::assertStringContainsString('aria-expanded', $js);
        self::assertStringContainsString('Escape', $js);
    }

    /** @return list<array<string, mixed>> */
    private function extractJsonLdBlocks(string $html): array
    {
        preg_match_all('/<script\s+type="application\/ld\+json">\s*(.*?)\s*<\/script>/s', $html, $matches);
        $blocks = [];
        foreach ($matches[1] as $raw) {
            $decoded = json_decode($raw, true);
            self::assertIsArray($decoded, 'JSON-LD inválido no HTML: ' . $raw);
            $blocks[] = $decoded;
        }
        return $blocks;
    }
}
