<?php

declare(strict_types=1);

use Seteban\Controllers\ContactController;
use Seteban\Controllers\EnrollmentController;
use Seteban\Controllers\PageController;
use Seteban\Controllers\SystemController;
use Seteban\Http\Request;
use Seteban\Http\Response;
use Seteban\Http\Router;

return static function (Router $router): void {
    // Rotas operacionais
    $router->get('/health', [SystemController::class, 'health']);
    $router->get('/robots.txt', [SystemController::class, 'robots']);

    // Rotas canônicas do sitemap (#3) e SEO (#12)
    $router->get('/', [PageController::class, 'home']);

    $router->get('/o-seminario', [PageController::class, 'seminario']);
    $router->get('/o-seminario/historia', [PageController::class, 'historia']);
    $router->get('/o-seminario/declaracao-de-fe', [PageController::class, 'declaracaoFe']);
    $router->get('/o-seminario/diretoria', [PageController::class, 'diretoria']);
    $router->get('/o-seminario/unidades', [PageController::class, 'unidades']);

    $router->get('/cursos', [PageController::class, 'coursesIndex']);
    $router->get('/cursos/{slug}', [PageController::class, 'courseShow']);

    $router->get('/matriculas', [EnrollmentController::class, 'show']);
    $router->post('/matriculas', [EnrollmentController::class, 'submit']);

    $router->get('/blog', [PageController::class, 'placeholder']);
    $router->get('/blog/{slug}', [PageController::class, 'blogShow']);

    $router->get('/contato', [ContactController::class, 'show']);
    $router->post('/contato', [ContactController::class, 'submit']);

    // Redirecionamentos 301 de aliases para rotas canônicas
    $router->redirect('/sobre', '/o-seminario', 301);
    $router->redirect('/inscricao', '/matriculas', 301);

    // Antiga seção "Notícias" virou "Blog" (#34): preserva links já compartilhados.
    $router->redirect('/noticias', '/blog', 301);
    $router->get(
        '/noticias/{slug}',
        static fn (Request $request): Response => Response::redirect('/blog/' . (string) $request->param('slug', ''), 301)
    );
};
