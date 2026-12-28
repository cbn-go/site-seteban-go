<?php

declare(strict_types=1);

namespace Seteban\View;

use eftec\bladeone\BladeOne;
use RuntimeException;

final class BladeRenderer implements ViewRendererInterface
{
    private BladeOne $blade;

    public function __construct(
        string $viewsPath,
        string $cachePath,
        bool $debug = false,
        private readonly ?string $publicPath = null,
    ) {
        if (!is_dir($viewsPath)) {
            throw new RuntimeException("Diretório de views não encontrado: {$viewsPath}");
        }

        if (!is_dir($cachePath) && !mkdir($cachePath, 0755, true) && !is_dir($cachePath)) {
            throw new RuntimeException("Não foi possível criar o diretório de cache de views: {$cachePath}");
        }

        if (!is_writable($cachePath)) {
            throw new RuntimeException("Diretório de cache de views sem permissão de escrita: {$cachePath}");
        }

        $mode = $debug ? BladeOne::MODE_DEBUG : BladeOne::MODE_AUTO;
        $this->blade = new class ($viewsPath, $cachePath, $mode) extends BladeOne {
            protected string $echoFormat = '\htmlspecialchars((string) (%s ?? \'\'), ENT_QUOTES | ENT_SUBSTITUTE, \'UTF-8\', false)';

            public static function e(mixed $value): string
            {
                if (\is_array($value) || \is_object($value)) {
                    return \htmlspecialchars(\print_r($value, true), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
                }

                return \htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
            }
        };
    }

    /** @param array<string, mixed> $data */
    public function render(string $view, array $data = []): string
    {
        if ($this->publicPath !== null) {
            $data['assetCssUrl'] ??= $this->assetUrl('app.css');
            $data['assetJsUrl'] ??= $this->assetUrl('app.js');
        }

        return $this->blade->run($view, $data);
    }

    private function assetUrl(string $file): string
    {
        $path = rtrim((string) $this->publicPath, '/\\') . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . $file;
        $version = is_file($path) ? (string) filemtime($path) : '0';

        return '/assets/' . $file . '?v=' . $version;
    }
}
