<?php
namespace App\Middleware;

use flight\Engine;

class AuthMiddleware
{
    protected Engine $app;
    protected string $role;

    public function __construct(Engine $app, string $role = 'user')
    {
        $this->app  = $app;
        $this->role = $role;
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
            $this->app->redirect('/');
            exit;
        }
    }
}
