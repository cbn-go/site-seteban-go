<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;
use Seteban\Application;
use Seteban\Config\Config;
use Seteban\Http\Request;

final class HealthAndRobotsTest extends TestCase
{
    private string $projectRoot;

    protected function setUp(): void
    {
        $this->projectRoot = dirname(__DIR__, 2);
    }

    public function testHealthEndpointReturnsJsonOkWithNoStore(): void
    {
        $app = Application::boot($this->projectRoot);
        $response = $app->handle(new Request('GET', '/health'));

        self::assertSame(200, $response->statusCode);
        self::assertSame('application/json; charset=UTF-8', $response->headers['Content-Type'] ?? null);
        self::assertStringContainsString('no-store', $response->headers['Cache-Control'] ?? '');

        $decoded = json_decode($response->body, true);
        self::assertSame(['status' => 'ok', 'app' => 'SETEBAN-GO'], $decoded);
    }

    public function testRobotsAllowsIndexingAndPointsToSitemapInProduction(): void
    {
        $config = new Config([
            'app' => [
                'name' => 'SETEBAN-GO',
                'env' => 'production',
                'debug' => false,
                'url' => 'https://seteban.cbngo.org.br',
            ],
        ]);
        $app = new Application($this->projectRoot, $config);

        $robots = $app->handle(new Request('GET', '/robots.txt'));
        self::assertSame(200, $robots->statusCode);
        self::assertSame('text/plain; charset=UTF-8', $robots->headers['Content-Type'] ?? null);
        self::assertStringContainsString('Allow: /', $robots->body);
        self::assertStringContainsString('Disallow: /matriculas?*', $robots->body);
        self::assertStringContainsString('Sitemap: https://seteban.cbngo.org.br/sitemap.xml', $robots->body);

        $home = $app->handle(new Request('GET', '/'));
        self::assertArrayNotHasKey('X-Robots-Tag', $home->headers);
    }

    public function testStagingDisallowsRobotsAndAddsNoindexHeader(): void
    {
        $config = new Config([
            'app' => [
                'name' => 'SETEBAN-GO',
                'env' => 'staging',
                'debug' => false,
                'url' => 'https://faithful-moccasin-bat-88.hostingersite.com',
            ],
        ]);
        $app = new Application($this->projectRoot, $config);

        $robots = $app->handle(new Request('GET', '/robots.txt'));
        self::assertSame(200, $robots->statusCode);
        self::assertStringContainsString('Disallow: /', $robots->body);
        self::assertStringNotContainsString('Allow: /', $robots->body);

        $home = $app->handle(new Request('GET', '/'));
        self::assertSame('noindex, nofollow', $home->headers['X-Robots-Tag'] ?? null);
    }
}
