<?php

/**
 * Routes de l'API REST (JSON).
 *
 * Chargé depuis public/index.php, après les routes web (app/config/routes.php)
 * et avant $app->start().
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 */

use App\api\v1\DepenseControllerV1;
use App\api\v2\DepenseControllerV2;
use flight\net\Router;
use App\api\Reponse;
use App\api\DeprecationMiddleware;
use flight\net\Route;

$router->group('/api/v1', function (Router $router) {
    $router->get('/depenses', [DepenseControllerV1::class, 'lister']);
    $router->get('/depenses/@id:[0-9]+', [DepenseControllerV1::class, 'lire']);
    $router->post('/depenses', [DepenseControllerV1::class, 'creer']);
    $router->put('/depenses/@id:[0-9]+', [DepenseControllerV1::class, 'modifier']);
    $router->delete('/depenses/@id:[0-9]+', [DepenseControllerV1::class, 'supprimer']);
}, [DeprecationMiddleware::class]);

$router->group('/api/v2', function (Router $router) {
    $router->get('/depenses', [DepenseControllerV2::class, 'lister']);
    $router->get('/depenses/@id:[0-9]+', [DepenseControllerV2::class, 'lire']);
    $router->post('/depenses', [DepenseControllerV2::class, 'creer']);
    $router->put('/depenses/@id:[0-9]+', [DepenseControllerV2::class, 'modifier']);
    $router->delete('/depenses/@id:[0-9]+', [DepenseControllerV2::class, 'supprimer']);
});

$app->map('notFound', function () use ($app) {
    if (str_starts_with($app->request()->url, '/api/v2/')) {
        Reponse::erreurV2($app, 'NOT_FOUND', 'Ressource introuvable', 404);
        return;
    }

    if (str_starts_with($app->request()->url, '/api/')) {
        Reponse::erreur($app, 'Ressource introuvable', 404);
        return;
    }

    $html = $app->view()->fetch('error', ['code' => 404]);
    $response = $app->response();
    $response->clearBody();
    $response->status(404);
    $response->write($html)->send();
});

$app->map('methodNotFound', function (Route $route) use ($app) {
    $app->response()->setHeader('Allow', implode(', ', $route->methods));

    if (str_starts_with($app->request()->url, '/api/v2/')) {
        Reponse::erreurV2($app, 'METHODE_NON_AUTORISEE', 'Méthode non autorisée', 405);
        return;
    }

    if (str_starts_with($app->request()->url, '/api/')) {
        Reponse::erreur($app, 'Méthode non autorisée', 405);
        return;
    }

    $app->halt(405, $app->view()->fetch('error', ['code' => 405]));
});
