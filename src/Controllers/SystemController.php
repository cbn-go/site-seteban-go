<?php

declare(strict_types=1);

namespace Seteban\Controllers;

use Seteban\Config\Config;
use Seteban\Content\SeoRepository;
use Seteban\Http\Request;
use Seteban\Http\Response;

final class SystemController
{
    public function __construct(
        private readonly Config $config,
        private readonly SeoRepository $seo,
    ) {
    }

    public function health(Request $request): Response
    {
        return Response::json(
            [
                'status' => 'ok',
                'app' => (string) $this->config->get('app.name', 'SETEBAN-GO'),
            ],
            200,
            ['Cache-Control' => 'no-store, no-cache, must-revalidate']
        );
    }

    public function robots(Request $request): Response
    {
        $env = strtolower((string) $this->config->get('app.env', 'production'));
        if ($env === 'staging') {
            return Response::text("User-agent: *\nDisallow: /\n");
        }

        $site = $this->seo->siteConfig();
        $baseUrl = rtrim((string) ($site['base_url'] ?? $this->config->get('app.url', 'https://seteban.cbngo.org.br')), '/');

        $content = implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /matriculas?*',
            'Sitemap: ' . $baseUrl . '/sitemap.xml',
            '',
        ]);

        return Response::text($content);
    }
}
