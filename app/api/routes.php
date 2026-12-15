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
use flight\net\Router;

$router->group('/api/v1', function (Router $router) {
    $router->get('/depenses', [DepenseControllerV1::class, 'lister']);
    $router->get('/depenses/@id:[0-9]+', [DepenseControllerV1::class, 'lire']);
});
