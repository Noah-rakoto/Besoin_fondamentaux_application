<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\AdminController;
use App\Controller\AuthController;
use App\Controller\DashboardController;
use App\Controller\DepenseController;
use App\Controller\HomeController;
use App\Controller\RegisterController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use flight\net\Router;
use App\Controller\ProfileController;

$router->group('', function (Router $router) {

    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->post('/logout', [AuthController::class, 'logOut']);

    $router->get('/register', [RegisterController::class, 'showRegister']);
    $router->post('/register', [RegisterController::class, 'register']);

    // Logged-in users only
    $router->group('', function (Router $router) {
        $router->get('/', [HomeController::class, 'index']);
        // $router->get('/profile', [ProfileController::class, 'index']);
    }, [AuthMiddleware::class]);

    $router->group('/dashboard', function (Router $router) {
        $router->get('', [DashboardController::class, 'index']);
    }, [AdminMiddleware::class]);

    $router->group('/profile', function (Router $router) {
        $router->get('', [ProfileController::class, 'index']);
        $router->get('/edit', [ProfileController::class, 'edit']);
        $router->post('/edit', [ProfileController::class, 'updateProfile']);
        $router->get('/change-password', [ProfileController::class, 'showChangePassword']);
        $router->post('/change-password', [ProfileController::class, 'changePassword']);
    }, [AuthMiddleware::class]);

    $router->group('/admin', function (Router $router) {
        // Admin-only routes go here
        $router->get('', [AdminController::class, 'index']);
        $router->get('/users', [AdminController::class, 'listUsers']);
        $router->get('/categories', [AdminController::class, 'pageCategories']);
        $router->post('/categories', [AdminController::class, 'Categories']);
        $router->get('/categories/list', [AdminController::class, 'listeCategories']);
        $router->post('/categories/@id/delete', [AdminController::class, 'modifierCategories']);
        $router->get('/categories/@id/edit', [AdminController::class, 'editCategories']);
        $router->post('/categories/@id/edit', [AdminController::class, 'updateCategories']);

    }, [AdminMiddleware::class]);

    $router->group('/depense', function (Router $router) {
        $router->get('', [DepenseController::class, 'index']);
        $router->get('/add', [DepenseController::class, 'showAddDepense']);
        // $router->post('/add', [DepenseController::class, 'addDepense']);
        // $router->get('/@id/edit', [DepenseController::class, 'showEditDepense']);
        // $router->post('/@id/edit', [DepenseController::class, 'editDepense']);
        // $router->post('/@id/delete', [DepenseController::class, 'deleteDepense']);
    }, [AuthMiddleware::class]);

}, [SecurityHeadersMiddleware::class, CsrfMiddleware::class]);
// 404 page
$app->map('notFound', function () use ($app) {
    $app->response()->status(404);
    $app->render('404');
});
