<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Seteban\Http\Request;
use Seteban\Http\Response;
use Seteban\Http\Router;

final class RouterTest extends TestCase
{
    public function testMatchesStaticGetAndPostRoutes(): void
    {
        $router = new Router();
        $router->get('/', static fn (Request $req): Response => Response::html('home'));
        $router->post('/matriculas', static fn (Request $req): Response => Response::html('enviado', 201));

        $resolver = static fn (callable|array $handler, Request $req): Response => $handler($req);

        $home = $router->dispatch(new Request('GET', '/'), $resolver);
        self::assertSame(200, $home->statusCode);
        self::assertSame('home', $home->body);

        $post = $router->dispatch(new Request('POST', '/matriculas'), $resolver);
        self::assertSame(201, $post->statusCode);
        self::assertSame('enviado', $post->body);
    }

    public function testMatchesTrailingSlashAndParameterizedSlugRoute(): void
    {
        $router = new Router();
        $router->get('/cursos', static fn (Request $req): Response => Response::html('cursos'));
        $router->get('/noticias/{slug}', static fn (Request $req): Response => Response::html('slug:' . $req->param('slug')));

        $resolver = static fn (callable|array $handler, Request $req): Response => $handler($req);

        $cursos = $router->dispatch(new Request('GET', '/cursos/'), $resolver);
        self::assertSame(200, $cursos->statusCode);
        self::assertSame('cursos', $cursos->body);

        $news = $router->dispatch(new Request('GET', '/noticias/aula-inaugural-2026'), $resolver);
        self::assertSame(200, $news->statusCode);
        self::assertSame('slug:aula-inaugural-2026', $news->body);
    }

    public function testRejectsInvalidSlugsAndPathTraversalWith404(): void
    {
        $router = new Router();
        $router->get('/noticias/{slug}', static fn (Request $req): Response => Response::html('ok'));

        $resolver = static fn (callable|array $handler, Request $req): Response => $handler($req);

        self::assertSame(404, $router->dispatch(new Request('GET', '/noticias/../../etc/passwd'), $resolver)->statusCode);
        self::assertSame(404, $router->dispatch(new Request('GET', '/noticias/INVALIDO!'), $resolver)->statusCode);
        self::assertSame(404, $router->dispatch(new Request('GET', '/nao-existe'), $resolver)->statusCode);
    }

    public function testRedirectsAliasesWithExpectedStatusAndLocation(): void
    {
        $router = new Router();
        $router->redirect('/sobre', '/o-seminario', 301);

        $resolver = static fn (callable|array $handler, Request $req): Response => $handler($req);

        $response = $router->dispatch(new Request('GET', '/sobre'), $resolver);

        self::assertSame(301, $response->statusCode);
        self::assertSame('/o-seminario', $response->headers['Location'] ?? null);
    }

    public function testHeadMatchesGetRouteWithEmptyBody(): void
    {
        $router = new Router();
        $router->get('/', static fn (Request $req): Response => Response::html('<h1>SETEBAN-GO</h1>'));

        $resolver = static fn (callable|array $handler, Request $req): Response => $handler($req);

        $response = $router->dispatch(new Request('HEAD', '/'), $resolver);

        self::assertSame(200, $response->statusCode);
        self::assertSame('', $response->body);
    }

    public function testReturns405WithAllowHeaderWhenMethodIsNotAllowed(): void
    {
        $router = new Router();
        $router->get('/cursos', static fn (Request $req): Response => Response::html('cursos'));

        $resolver = static fn (callable|array $handler, Request $req): Response => $handler($req);

        $response = $router->dispatch(new Request('POST', '/cursos'), $resolver);

        self::assertSame(405, $response->statusCode);
        self::assertArrayHasKey('Allow', $response->headers);
        self::assertStringContainsString('GET', $response->headers['Allow']);
        self::assertStringContainsString('HEAD', $response->headers['Allow']);
    }
}
