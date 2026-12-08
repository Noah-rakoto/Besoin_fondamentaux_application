<?php
namespace App\Controller;

use App\Model\User;
use App\Utils\Flash;
use flight\Engine;
use flight\database\SimplePdo;
use PDOException;

/**
 * Profile page of the logged-in user.
 * Route protected by AuthMiddleware, so $_SESSION['user'] is set here.
 */
class ProfileController
{
    protected Engine $app;
    protected SimplePdo $db;
    protected Flash $flash;

    public function __construct(Engine $app, SimplePdo $db, Flash $flash)
    {
        $this->app = $app;
        $this->db = $db;
        $this->flash = $flash;
    }

    public function index(): void
    {
        // The session only holds id_user, nom and role: read the e-mail from the database
        $user = (new User($this->db))->findById((int) $_SESSION['user']['id_user']);

        // Account deleted since login: clear the session and go back to login
        if ($user === null) {
            $_SESSION = [];
            $this->app->redirect('/login');
            return;
        }

        $this->app->render('profile', [
            'user' => $user,
            'role' => $user['role'],
        ]);
    }
    public function edit(): void
    {
        $user = (new User($this->db))->findById((int) $_SESSION['user']['id_user']);

        // Account deleted since login: clear the session and go back to login
        if ($user === null) {
            $_SESSION = [];
            $this->app->redirect('/login');
            return;
        }

        $this->app->render('profile_edit', [
            'user' => $user,
            'role' => $user['role'],
            'nom' => $user['nom'],
            'email' => $user['email'],
        ]);
    }
    public function updateProfile(): void
    {
        $user_id = (int) $_SESSION['user']['id_user'];
        $model = new User($this->db);

        try {
            $user = $model->findById($user_id);
        } catch (PDOException $e) {
            $this->app->redirect('/profile');
            return;
        }

        // Account deleted since login: clear the session and go back to login
        if ($user === null) {
            $_SESSION = [];
            $this->app->redirect('/login');
            return;
        }

        // 1. Read the POST data
        $new_name = trim($this->app->request()->data->nom ?? '');
        $new_email = trim($this->app->request()->data->email ?? '');
        $password = $this->app->request()->data->current_password ?? '';

        // 2. What changed?
        $nameChanged = $new_name !== $user['nom'];
        $emailChanged = $new_email !== $user['email'];

        // Nothing changed: nothing to do
        if (!$nameChanged && !$emailChanged) {
            $this->app->redirect('/profile');
            return;
        }

        // 3. Validate only what changed
        $errors = [];

        if ($nameChanged) {
            if ($new_name === '') {
                $errors['nom'] = 'Le nom est obligatoire.';
            } elseif (mb_strlen($new_name) > 100) {
                $errors['nom'] = 'Le nom ne doit pas dépasser 100 caractères.';
            }
        }

        try {
            if ($emailChanged) {
                if ($new_email === '') {
                    $errors['email'] = "L'e-mail est obligatoire.";
                } elseif (filter_var($new_email, FILTER_VALIDATE_EMAIL) === false) {
                    $errors['email'] = "L'e-mail n'est pas valide.";
                } elseif ($model->checkEmail($new_email)) {
                    $errors['email'] = 'Cet e-mail est déjà utilisé.';
                }

                // Changing the e-mail requires the current password
                if ($password === '') {
                    $errors['current_password'] = 'Le mot de passe est obligatoire pour changer d\'e-mail.';
                } elseif ($model->authenticate($user['email'], $password) === null) {
                    $errors['current_password'] = 'Mot de passe incorrect.';
                }
            }

            // 4. Errors: show the form again with what the user typed
            if ($errors !== []) {
                $this->app->response()->status(422);
                $this->app->render('profile_edit', [
                    'user' => array_merge($user, ['nom' => $new_name, 'email' => $new_email]),
                    'role' => $user['role'],
                    'errors' => $errors,
                ]);
                return;
            }

            // 5. Save
            $model->updateProfile($user_id, $new_name, $new_email);
        } catch (PDOException $e) {
            $this->app->response()->status(500);
            $this->app->render('profile_edit', [
                'user' => array_merge($user, ['nom' => $new_name, 'email' => $new_email]),
                'role' => $user['role'],
                'errors' => ['global' => 'Une erreur est survenue, veuillez réessayer plus tard.'],
            ]);
            return;
        }

        // Keep the name shown in the header up to date
        $_SESSION['user']['nom'] = $new_name;

        $this->flash->success('Profil mis à jour.');
        $this->app->redirect('/profile');
    }
    public function showChangePassword(): void
    {
        $user = (new User($this->db))->findById((int) $_SESSION['user']['id_user']);
        if ($user === null) {
            $_SESSION = [];
            $this->app->redirect('/login');
            return;
        }
        $this->app->render('profile_change_password', [
            'user' => $user,
            'role' => $user['role'],
        ]);
    }
    public function changePassword(): void
    {
        $user_id = (int) $_SESSION['user']['id_user'];
        $model = new User($this->db);

        try {
            $user = $model->findById($user_id);
        } catch (PDOException $e) {
            $this->app->redirect('/profile');
            return;
        }

        // Account deleted since login: clear the session and go back to login
        if ($user === null) {
            $_SESSION = [];
            $this->app->redirect('/login');
            return;
        }

        // 1. Read the POST data
        $current_password = $this->app->request()->data->old_password ?? '';
        $new_password = $this->app->request()->data->new_password ?? '';
        $confirm_password = $this->app->request()->data->new_password_confirm ?? '';

        // 2. Validate
        $errors = [];

        if ($current_password === '') {
            $errors['old_password'] = 'Le mot de passe actuel est obligatoire.';
        } elseif ($model->authenticate($user['email'], $current_password) === null) {
            $errors['old_password'] = 'Mot de passe incorrect.';
        }

        if (mb_strlen($new_password) < 8) {
            $errors['new_password'] = 'Le nouveau mot de passe doit faire au moins 8 caractères.';
        } elseif ($new_password !== $confirm_password) {
            $errors['new_password_confirm'] = 'Les mots de passe ne correspondent pas.';
        }
        // 3. Errors: show the form again (never send passwords back)
        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->app->render('profile_change_password', [
                'role' => $user['role'],
                'errors' => $errors,
            ]);
            return;
        }

        // 4. Save
        $model->updatePassword($user_id, $new_password);
        $this->flash->success('Mot de passe modifié.');
        $this->app->redirect('/profile');
    }
}
