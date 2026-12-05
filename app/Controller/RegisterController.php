<?php
namespace App\Controller;

use App\Model\User;
use flight\Engine;
use flight\database\SimplePdo;
use PDOException;

class RegisterController
{
    protected Engine $app;  
    protected SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db  = $db;
    }

    public function showRegister(): void
    {
        if (!empty($_SESSION['id_user'])) {
            $this->app->redirect('/');
            return;
        }
        $this->app->render('register', ['error' => $this->app->request()->query['error'] ?? null]);
    }

    public function register(): void
    {
        $email    = trim($this->app->request()->data->email ?? '');
        $password = $this->app->request()->data->password ?? '';
        $nom      = trim($this->app->request()->data->nom ?? '');

        if (empty($email) || empty($password) || empty($nom)) {
            $this->app->redirect('/register?error=1');
            return;
        }

        try {
            $userModel = new User($this->db);

            if ($userModel->checkEmail($email)) {
                $this->app->redirect('/register?error=2');
                return;
            }

            $userModel->register($email, $password, $nom);
        } catch (PDOException $e) {
            // 23000 = constraint violation (email already taken between check and insert)
            $this->app->redirect($e->getCode() === '23000' ? '/register?error=2' : '/register?error=3');
            return;
        }

        $this->app->redirect('/login');
    }
}