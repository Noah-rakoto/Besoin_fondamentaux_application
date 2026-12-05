<?php
namespace app\middlewares;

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

    public function before(array $params): void
    {
        if (empty($_SESSION['idUser'])) {
            $this->app->redirect('/login');
            exit;
        }

        if ($this->role === 'admin' && empty($_SESSION['isAdmin'])) {
            $this->app->redirect('/');
            exit;
        }
    }
}
