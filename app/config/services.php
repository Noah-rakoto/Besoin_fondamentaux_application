<?php

/**
 * Services + Dice DI wiring.
 *
 * Bootstrap (web) provides:
 *   @var \flight\Engine $app
 *   @var \App\Utils\Config      $config
 *   @var string                 $projectRoot
 *   @var string                 $ds
 *   @var string                 $nonce
 *
 * Runway 1.x also requires this file after loading config.php, with $config as
 * the raw array and no $app. Skip full wiring in that CLI context.
 */

use App\Utils\Config;
use App\Utils\DatabaseFactory;
use App\Utils\Mailer;
use Dice\Dice;
use flight\database\SimplePdo;
use flight\debug\tracy\TracyExtensionLoader;
use flight\Engine;
use Tracy\Debugger;
use App\Utils\Flash;
use App\Utils\Traduction;

// Runway loads config.php then services.php for config:get/set. No Engine yet.
if (!isset($app) || !($app instanceof Engine) || !($config instanceof Config)) {
    return;
}

// ---------------------------------------------------------------------------
// Tracy
// ---------------------------------------------------------------------------
$logDir = $projectRoot . $ds . 'app' . $ds . 'log';
if (!is_dir($logDir)) {
    mkdir($logDir, 0775, true);
}

if ($config->isDebug()) {
    Debugger::enable(Debugger::Development);
} else {
    Debugger::enable(Debugger::Production);
}
Debugger::$logDirectory = $logDir;
Debugger::$strictMode = true;

if (Debugger::$showBar === true && PHP_SAPI !== 'cli' && class_exists(TracyExtensionLoader::class)) {
    new TracyExtensionLoader($app);
}

// ---------------------------------------------------------------------------
// Database (SimplePdo) — required: throws if database.driver is not set
// ---------------------------------------------------------------------------
$db = DatabaseFactory::create($config);

// ---------------------------------------------------------------------------
// Views: plain PHP templates in app/views (Flight's native View)
// ---------------------------------------------------------------------------
// Variables available in every view
$app->view()->set('csp_nonce', $nonce);
$app->view()->set('app_env', $config->env());
// Always ends with a slash, so in views: $base_url . "login" works under subpaths too
$app->view()->set('base_url', $config->baseUrl());


// ---------------------------------------------------------------------------
// Session: native PHP sessions, used through $_SESSION
// ---------------------------------------------------------------------------
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $savePath = $config->get('session.save_path');
    if ($savePath !== null && $savePath !== '') {
        session_save_path((string) $savePath);
    }
    session_start([
        'use_strict_mode'  => true,  // refuse session IDs the server didn't create
        'use_only_cookies' => true,  // never accept the session ID from the URL
        'cookie_httponly'  => true,  // JavaScript can't read the session cookie
        'cookie_samesite'  => 'Lax', // cookie not sent on cross-site POSTs (CSRF)
    ]);
}
$flash = new Flash();
$app->view()->set('flash', $flash);   // every view can see it

// Langue choisie par l'utilisateur (mise en session à la connexion), français sinon
$trad = new Traduction((string) ($_SESSION['user']['langue'] ?? 'fr'));
$app->view()->set('trad', $trad);

// ---------------------------------------------------------------------------
// Mailer: PHPMailer configuration for sending emails
// ---------------------------------------------------------------------------
$mailer = new Mailer($config);

// CSRF token: one per session, checked by CsrfMiddleware on every POST.
// Views print it with partials/csrf.php.
if (PHP_SAPI !== 'cli') {
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    $app->view()->set('csrf_token', $_SESSION['csrf_token']);
}

// ---------------------------------------------------------------------------
// Dice + Engine substitutions (required — see Flight DI docs)
// ---------------------------------------------------------------------------
$container = new Dice();

// Critical: reuse the same Engine instance; do not construct a new one
$substitutions = [
    Engine::class => $app,
    Config::class => $config,
    SimplePdo::class => $db,
    Flash::class => $flash,
    Traduction::class => $trad,
    Mailer::class => $mailer,
];

$container = $container->addRule('*', [
    'substitutions' => $substitutions,
]);

// Shared rules for classes resolved by name (belt + suspenders)
$container = $container->addRule(Config::class, ['shared' => true]);
$container = $container->addRule(SimplePdo::class, ['shared' => true]);
$container = $container->addRule(Mailer::class, ['shared' => true]);

$app->registerContainerHandler(function ($class, $params) use ($container) {
    return $container->create($class, $params);
});

// Helper for non-route code: $app->make(SomeClass::class)
$app->map('make', function ($class, $params = []) use ($container) {
    return $container->create($class, $params);
});
