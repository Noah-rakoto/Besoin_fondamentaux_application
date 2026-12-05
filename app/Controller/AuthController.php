<?php
namespace App\Controller;

use App\Model\User;
use flight\Engine;
use flight\database\SimplePdo;
use PDOException;

class AuthController
{
    protected Engine $app;
    protected SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db  = $db;
    }

    public function showLogin(): void
    {
        if (!empty($_SESSION['user'])) {
            $this->app->redirect('/');
            return;
        }
        $this->app->render('login', ['error' => $this->app->request()->query['error'] ?? null]);
    }

    public function login(): void
    {
        $email    = trim($this->app->request()->data->email ?? '');
        $password = $this->app->request()->data->password ?? '';

        try {
            $user = (new User($this->db))->authenticate($email, $password);
        } catch (PDOException $e) {
            $this->app->redirect('/login?error=2');
            return;
        }

        if ($user === null) {
            $this->app->redirect('/login?error=1');
            return;
        }

        session_regenerate_id(true);
        // Session contract: user = {id_user, nom, role}
        $_SESSION['user'] = [
            'id_user' => (int) $user['id_user'],
            'nom'     => $user['nom'],
            'role'    => $user['role'],
        ];
        $this->app->redirect($user['role'] === 'admin' ? '/dashboard' : '/');
    }

    public function logOut(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                (string) session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
        $this->app->redirect('/login');
    }
}