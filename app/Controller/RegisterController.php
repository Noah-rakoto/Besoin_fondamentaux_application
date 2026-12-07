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
        if (!empty($_SESSION['user'])) {
            $this->app->redirect('/');
            return;
        }
        $this->app->render('register', ['errors' => [], 'old' => []]);
    }

    public function register(): void
    {
        $data = $this->app->request()->data;
        $form = [
            'nom'              => trim((string) ($data->nom ?? '')),
            'email'            => trim((string) ($data->email ?? '')),
            'password'         => (string) ($data->password ?? ''),
            'password_confirm' => (string) ($data->password_confirm ?? ''),
        ];

        $userModel = new User($this->db);

        try {
            $errors = $userModel->validateInscription($form);

            if ($errors === []) {
                $userModel->register($form['email'], $form['password'], $form['nom']);
                $this->app->redirect('/login?registered=1');
                return;
            }
        } catch (PDOException $e) {
            try {
                $emailTaken = $userModel->checkEmail($form['email']);
            } catch (PDOException $e2) {
                $emailTaken = false;
            }
            $errors = $emailTaken
                ? ['email' => 'Cet e-mail est déjà utilisé.']
                : ['global' => 'Une erreur est survenue, veuillez réessayer plus tard.'];
        }

        // Invalid: show the form again with the errors and what was typed (never the password)
        $this->app->response()->status(422);
        $this->app->render('register', [
            'errors' => $errors,
            'old'    => ['nom' => $form['nom'], 'email' => $form['email']],
        ]);
    }
}
