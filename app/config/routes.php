<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\AdminController;
use App\Controller\AuditController;
use App\Controller\AuthController;
use App\Controller\CorbeilleController;
use App\Controller\DashboardController;
use App\Controller\DepenseController;
use App\Controller\HomeController;
use App\Controller\PreferenceController;
use App\Controller\RegisterController;
use App\Controller\VerificationController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use flight\net\Route;
use flight\net\Router;
use Tracy\Debugger;
use App\Controller\ProfileController;

$router->group('', function (Router $router) {

    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->post('/logout', [AuthController::class, 'logOut']);
    $router->get('/forgot', [AuthController::class, 'forgotmdp']);
    $router->post('/forgot', [AuthController::class, 'sendResetLink']);
    $router->get('/reset-password', [AuthController::class, 'showReset']);
    $router->post('/reset-password', [AuthController::class, 'resetPassword']);
    $router->get('/register', [RegisterController::class, 'showRegister']);
    $router->post('/register', [RegisterController::class, 'register']);

    $router->get('/email/verify/@token', [VerificationController::class, 'verifyEmail']);
    $router->get('/email/resend', [VerificationController::class, 'showResend']);
    $router->post('/email/resend', [VerificationController::class, 'resend']);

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

    $router->group('/preferences', function (Router $router) {
        $router->get('', [PreferenceController::class, 'index']);
        $router->post('', [PreferenceController::class, 'enregistrer']);
    }, [AuthMiddleware::class]);

    $router->group('/email', function (Router $router) {
        $router->get('/confirm/@token', [VerificationController::class, 'confirmEmailChange']);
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
        $router->get('/journal', [AuditController::class, 'index']);

    }, [AdminMiddleware::class]);

    $router->group('/depense', function (Router $router) {
        $router->get('', [DepenseController::class, 'index']);
        $router->get('/add', [DepenseController::class, 'showAddDepense']);
        $router->post('/add', [DepenseController::class, 'addDepense']);
        $router->get('/@id:[0-9]+/edit', [DepenseController::class, 'showEditDepense']);
        $router->post('/@id:[0-9]+/edit', [DepenseController::class, 'editDepense']);
        $router->post('/@id:[0-9]+/delete', [DepenseController::class, 'deleteDepense']);
        $router->get('/@id:[0-9]+/details', [DepenseController::class, 'getDepenseFiche']);
    }, [AuthMiddleware::class]);

    $router->group('/corbeille', function (Router $router) {
        $router->get('', [CorbeilleController::class, 'index']);
        $router->post('/@id:[0-9]+/restore', [CorbeilleController::class, 'restore']);
    }, [AuthMiddleware::class]);

    // Suppression définitive : admin seulement
    $router->group('/corbeille', function (Router $router) {
        $router->post('/@id:[0-9]+/delete', [CorbeilleController::class, 'destroy']);
    }, [AdminMiddleware::class]);
}, [SecurityHeadersMiddleware::class, CsrfMiddleware::class]);


// 404: the URL does not exist
$app->map('notFound', function () use ($app) {
    $html = $app->view()->fetch('error', ['code' => 404]);
    $response = $app->response();
    $response->clearBody();
    $response->status(404);
    $response->write($html)->send();
});

// 405: the URL exists but not with this HTTP method (e.g. GET on a POST-only route)
$app->map('methodNotFound', function (Route $route) use ($app) {
    $app->response()->setHeader('Allow', implode(', ', $route->methods));
    $app->halt(405, $app->view()->fetch('error', ['code' => 405]));
});

// 500: uncaught exception. Only used when flight.handle_errors is true (APP_DEBUG off);
// in debug mode Tracy shows the full error instead.
// The real error goes to app/log, the user only sees a generic message.
$app->map('error', function (Throwable $e) use ($app) {
    Debugger::log($e, Debugger::EXCEPTION);

    try {
        $html = $app->view()->fetch('error', ['code' => 500]);
    } catch (Throwable $viewError) {
        // The error page itself failed (e.g. broken view): plain fallback, still no details
        Debugger::log($viewError, Debugger::EXCEPTION);
        $html = '<h1>500 — Erreur interne</h1><p>Une erreur est survenue. Veuillez réessayer plus tard.</p>';
    }

    $response = $app->response();
    $response->cache(0)->clearBody();
    $response->status(500);
    $response->write($html)->send();
});
