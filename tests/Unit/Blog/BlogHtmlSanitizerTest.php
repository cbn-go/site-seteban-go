<?php

declare(strict_types=1);

namespace Tests\Unit\Blog;

use PHPUnit\Framework\TestCase;
use Seteban\Content\Blog\BlogHtmlSanitizer;

final class BlogHtmlSanitizerTest extends TestCase
{
    private BlogHtmlSanitizer $sanitizer;

    protected function setUp(): void
    {
        $this->sanitizer = new BlogHtmlSanitizer();
    }

    public function testRemovesScriptsEventHandlersAndDangerousUrls(): void
    {
        $html = $this->sanitizer->sanitize(
            '<p onclick="steal()">Olá <script>alert(1)</script><style>p{}</style>'
            . '<a href="javascript:alert(1)">x</a> <a href=" JaVa&#10;script:alert(1)">y</a>'
            . '<img src="data:image/png;base64,AAAA" alt="d"><img src="x" onerror="alert(1)"></p>'
        );

        self::assertStringNotContainsString('script', strtolower($html));
        self::assertStringNotContainsString('onclick', $html);
        self::assertStringNotContainsString('onerror', $html);
        self::assertStringNotContainsString('data:', $html);
        self::assertStringNotContainsString('<style', $html);
        self::assertStringContainsString('Olá', $html);
    }

    public function testKeepsEditorialMarkupAndHardensLinksAndImages(): void
    {
        $html = $this->sanitizer->sanitize(
            '<h2 class="x" style="color:red">Título</h2><ul><li><strong>um</strong></li></ul>'
            . '<blockquote cite="https://bible.com">Verso</blockquote>'
            . '<p><a href="https://cbngo.org.br" target="_blank">CBN</a> <a href="/contato">contato</a> <a href="mailto:a@b.org">mail</a></p>'
            . '<figure><img src="https://painel.cbngo.org.br/storage/seteban/a.webp" alt="Turma" width="800" height="600"><figcaption>Turma</figcaption></figure>'
        );

        self::assertStringContainsString('<h2 class="x">Título</h2>', $html);
        self::assertStringContainsString('<li><strong>um</strong></li>', $html);
        self::assertStringContainsString('<blockquote cite="https://bible.com">', $html);
        self::assertStringContainsString('href="https://cbngo.org.br" target="_blank" rel="noopener noreferrer"', $html);
        self::assertStringContainsString('href="/contato"', $html);
        self::assertStringContainsString('href="mailto:a@b.org"', $html);
        self::assertStringContainsString('loading="lazy"', $html);
        self::assertStringContainsString('<figcaption>Turma</figcaption>', $html);
        self::assertStringNotContainsString('style=', $html);
    }

    public function testKeepsOnlyYoutubeIframes(): void
    {
        $html = $this->sanitizer->sanitize(
            '<iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ" onload="x()"></iframe>'
            . '<iframe src="https://evil.example/embed/abc"></iframe>'
            . '<iframe src="https://www.youtube-nocookie.com/embed/abcdefg" title="Culto"></iframe>'
        );

        self::assertStringContainsString('src="https://www.youtube.com/embed/dQw4w9WgXcQ"', $html);
        self::assertStringContainsString('src="https://www.youtube-nocookie.com/embed/abcdefg"', $html);
        self::assertStringContainsString('title="Culto"', $html);
        self::assertStringContainsString('title="Vídeo do YouTube"', $html);
        self::assertStringNotContainsString('evil.example', $html);
        self::assertStringNotContainsString('onload', $html);
    }

    public function testDemotesH1AndUnwrapsUnknownTags(): void
    {
        $html = $this->sanitizer->sanitize('<h1>Topo</h1><section><p>Texto <font color="red">vermelho</font></p></section>');

        self::assertSame('<h2>Topo</h2><p>Texto vermelho</p>', $html);
    }

    public function testEmptyInput(): void
    {
        self::assertSame('', $this->sanitizer->sanitize(null));
        self::assertSame('', $this->sanitizer->sanitize('   '));
    }
}
