<?php
namespace App\Controller;

use App\Model\AuditLog;
use App\Model\User;
use App\Model\UserPreference;
use App\Utils\Flash;
use App\Utils\Mailer;
use flight\Engine;
use flight\database\SimplePdo;
use PDOException;
use PHPMailer\PHPMailer\Exception as MailerException;

/**
 * Profile page of the logged-in user.
 * Route protected by AuthMiddleware, so $_SESSION['user'] is set here.
 */
class ProfileController
{
    protected Engine $app;
    protected SimplePdo $db;
    protected Flash $flash;
    protected Mailer $mailer;

    public function __construct(Engine $app, SimplePdo $db, Flash $flash, Mailer $mailer)
    {
        $this->app = $app;
        $this->db = $db;
        $this->flash = $flash;
        $this->mailer = $mailer;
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
            if ($nameChanged && !$emailChanged) {
                $model->updateProfile($user_id, $new_name, $user['email']);
                $_SESSION['user']['nom'] = $new_name;
                $this->flash->success('Profil mis à jour.');
            } elseif ($emailChanged) {
                $token     = bin2hex(random_bytes(32));
                $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));
                $model->storePendingEmail($user_id, $new_email, $token, $expiresAt);

                if ($nameChanged) {
                    $model->updateProfile($user_id, $new_name, $user['email']);
                    $_SESSION['user']['nom'] = $new_name;
                }
                
                try {
                    $this->mailer->sendEmailChangeVerification($new_email, $user['nom'], $token);
                    $this->flash->success(
                        'Un e-mail de confirmation a été envoyé à ' . htmlspecialchars($new_email) .
                        '. Votre adresse actuelle reste active jusqu\'à confirmation.'
                    );
                } catch (MailerException $e) {
                    error_log('Email change mail error: ' . $e->getMessage());
                    $this->flash->error('L\'e-mail de confirmation n\'a pas pu être envoyé. Votre adresse actuelle reste active, veuillez réessayer plus tard.');
                }
            }
            
        } catch (PDOException $e) {
            $this->app->response()->status(500);
            $this->app->render('profile_edit', [
                'user' => array_merge($user, ['nom' => $new_name, 'email' => $new_email]),
                'role' => $user['role'],
                'errors' => ['global' => 'Une erreur est survenue, veuillez réessayer plus tard.'],
            ]);
            return;
        }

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

        // Journal : changement de mot de passe
        $ip = (string) $this->app->request()->ip;
        (new AuditLog($this->db))->log($user_id, AuditLog::PASSWORD_CHANGE, "user:$user_id", $ip);

        // Notification par e-mail, si l'utilisateur l'a gardée dans ses préférences
        if ((new UserPreference($this->db))->findByUser($user_id)['notifications']) {
            try {
                $this->mailer->sendPasswordChangedEmail($user['email'], $user['nom']);
            } catch (MailerException $e) {
                // Le mot de passe est déjà changé : l'échec de la notification ne bloque rien
                error_log('Password changed mail error: ' . $e->getMessage());
            }
        }

        $this->flash->success('Mot de passe modifié.');
        $this->app->redirect('/profile');
    }
}
