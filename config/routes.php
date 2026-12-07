<?php

declare(strict_types=1);

use Seteban\Controllers\PageController;
use Seteban\Http\Router;

return static function (Router $router): void {
    // Rotas canônicas do sitemap (#3) e SEO (#12)
    $router->get('/', [PageController::class, 'home']);

    $router->get('/o-seminario', [PageController::class, 'placeholder']);
    $router->get('/o-seminario/historia', [PageController::class, 'placeholder']);
    $router->get('/o-seminario/declaracao-de-fe', [PageController::class, 'placeholder']);
    $router->get('/o-seminario/diretoria', [PageController::class, 'placeholder']);
    $router->get('/o-seminario/unidades', [PageController::class, 'placeholder']);

    $router->get('/cursos', [PageController::class, 'placeholder']);
    $router->get('/cursos/bacharel-livre-em-teologia', [PageController::class, 'placeholder']);

    $router->get('/matriculas', [PageController::class, 'placeholder']);

    $router->get('/noticias', [PageController::class, 'placeholder']);
    $router->get('/noticias/{slug}', [PageController::class, 'newsShow']);

    $router->get('/contato', [PageController::class, 'placeholder']);

    // Redirecionamentos 301 de aliases para rotas canônicas
    $router->redirect('/sobre', '/o-seminario', 301);
    $router->redirect('/inscricao', '/matriculas', 301);
};
