<?php

namespace App\Middleware;

use flight\Engine;

class AuthMiddleware
{
    protected Engine $app;
    /** Required role; subclasses override it (see AdminMiddleware). */
    protected string $role = 'user';

    // Only class-typed parameters here: Dice 4.0.4 breaks on scalar ones under PHP 8.5
    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * @param array<string, mixed> $params
     */
    public function before(array $params): void
    {
        if (empty($_SESSION['user']['id_user'])) {
            $this->app->redirect('/login');
            exit;
        }

        if ($this->role === 'admin' && ($_SESSION['user']['role'] ?? null) !== 'admin') {
            $html = $this->app->view()->fetch('error', [
                'code' => 403,
                'message' => 'Cette page est réservée aux administrateurs.',
            ]);
            $this->app->halt(403, $html);
        }
    }
}
