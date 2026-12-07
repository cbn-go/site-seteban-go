<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Seteban\View\BladeRenderer;

final class BladeRendererTest extends TestCase
{
    private string $tempDir;
    private string $viewsDir;
    private string $cacheDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'seteban-blade-test-' . bin2hex(random_bytes(4));
        $this->viewsDir = $this->tempDir . DIRECTORY_SEPARATOR . 'views';
        $this->cacheDir = $this->tempDir . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'views';
        mkdir($this->viewsDir . DIRECTORY_SEPARATOR . 'layouts', 0755, true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
    }

    public function testRendersBladeInheritanceEscapingAndAutoCreatesCacheDir(): void
    {
        file_put_contents(
            $this->viewsDir . DIRECTORY_SEPARATOR . 'layouts' . DIRECTORY_SEPARATOR . 'test.blade.php',
            '<!doctype html><html><title>@yield("title")</title><body>@yield("content")</body></html>'
        );
        file_put_contents(
            $this->viewsDir . DIRECTORY_SEPARATOR . 'sample.blade.php',
            '@extends("layouts.test")@section("title", $title)@section("content")<p>{{ $unsafe }}</p><div>{!! $trusted !!}</div>@endsection'
        );

        self::assertDirectoryDoesNotExist($this->cacheDir);

        $renderer = new BladeRenderer($this->viewsDir, $this->cacheDir, debug: true);
        $html = $renderer->render('sample', [
            'title' => 'SETEBAN-GO',
            'unsafe' => '<script>alert(1)</script>',
            'trusted' => '<strong>Teologia ao seu alcance</strong>',
        ]);

        self::assertDirectoryExists($this->cacheDir);
        self::assertStringContainsString('<title>SETEBAN-GO</title>', $html);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        self::assertStringNotContainsString('<script>alert(1)</script>', $html);
        self::assertStringContainsString('<strong>Teologia ao seu alcance</strong>', $html);
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $items = scandir($dir) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }
}
