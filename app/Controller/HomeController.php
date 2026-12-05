<?php
namespace App\Controller;

use App\Model\User;
use flight\Engine;
use flight\database\SimplePdo;

/**
 * Temporary home page: shows who is logged in.
 * Route protected by AuthMiddleware, so $_SESSION['user'] is set here.
 */
class HomeController
{
    protected Engine $app;
    protected SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db  = $db;
    }

    public function index(): void
    {
        $user = (new User($this->db))->findById((int) $_SESSION['user']['id_user']);

        // Account deleted since login: clear the session and go back to login
        if ($user === null) {
            $_SESSION = [];
            $this->app->redirect('/login');
            return;
        }

        $this->app->render('home', ['user' => $user , 'role' => $user['role']]);
    }
}
