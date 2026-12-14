<?php
namespace App\Controller;

use App\Model\AuditLog;
use App\Model\LoginAttempt;
use App\Model\PasswordResetToken;
use App\Model\User;
use App\Model\UserPreference;
use App\Utils\Config;
use App\Utils\Mailer;
use flight\Engine;
use flight\database\SimplePdo;
use PDOException;
use PHPMailer\PHPMailer\Exception as MailerException;

class AuthController
{
    protected Engine $app;
    protected SimplePdo $db;
    protected Config $config;
    protected Mailer $mailer;

    public function __construct(Engine $app, SimplePdo $db, Config $config, Mailer $mailer)
    {
        $this->app    = $app;
        $this->db     = $db;
        $this->config = $config;
        $this->mailer = $mailer;
    }

    // -------------------------------------------------------------------------
    // Login / Logout
    // -------------------------------------------------------------------------

    public function showLogin(): void
    {
        if (!empty($_SESSION['user'])) {
            $this->app->redirect('/');
            return;
        }
        $this->app->render('login', [
            'error'      => null,
            'old'        => [],
            'registered' => ($this->app->request()->query['registered'] ?? null) === '1',
            'reset'      => ($this->app->request()->query['reset'] ?? null) === '1',
        ]);
    }

    public function login(): void
    {
        $email    = trim($this->app->request()->data->email ?? '');
        $password = $this->app->request()->data->password ?? '';
        $ip       = (string) $this->app->request()->ip;
        $attempts = new LoginAttempt($this->db);
        $auditLog = new AuditLog($this->db);

        try {
            if ($attempts->isLocked($email, $ip)) {
                // Journal : tentative de connexion bloquée
                $auditLog->log(null, AuditLog::LOGIN_FAILED, "email:$email (locked)", $ip);
                
                $this->app->response()->status(429);
                $this->app->render('login', [
                    'error' => 'Trop de tentatives de connexion. Réessayez dans 15 minutes.',
                    'old'   => ['email' => $email],
                ]);
                return;
            }

            $user = (new User($this->db))->authenticate($email, $password);

            if ($user === null) {
                $attempts->recordFailure($email, $ip);
                // Journal : connexion échouée
                $auditLog->log(null, AuditLog::LOGIN_FAILED, "email:$email", $ip);
            } else {
                // Check if email is verified
                if ($user['email_verified_at'] === null) {
                    $baseUrl = rtrim((string) $this->app->get('flight.base_url'), '/');
                    $this->app->response()->status(403);
                    $this->app->render('login', [
                        'error' => 'Veuillez vérifier votre adresse e-mail avant de vous connecter.',
                        'resendUrl' => $baseUrl . '/email/resend',
                        'old' => ['email' => $email],
                    ]);
                    return;
                }
                $attempts->clear($email);
                $preferences = (new UserPreference($this->db))->findByUser((int) $user['id_user']);
                // Journal : connexion réussie
                $auditLog->log((int) $user['id_user'], AuditLog::LOGIN_SUCCESS, null, $ip);
            }
        } catch (PDOException $e) {
            $this->app->response()->status(500);
            $this->app->render('login', [
                'error' => 'Une erreur est survenue, veuillez réessayer plus tard.',
                'old'   => ['email' => $email],
            ]);
            return;
        }

        if ($user === null) {
            $this->app->response()->status(422);
            $this->app->render('login', [
                'error' => "L'e-mail ou le mot de passe est incorrect.",
                'old'   => ['email' => $email],
            ]);
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id_user' => (int) $user['id_user'],
            'nom'     => $user['nom'],
            'role'    => $user['role'],
            'langue'  => $preferences['langue'],
        ];

        if ($user['role'] === 'admin') {
            $this->app->redirect('/dashboard');
        } else {
            $this->app->redirect('/depense');
        }
    }

    public function logOut(): void
    {
        $auditLog = new AuditLog($this->db);
        $user_id = $_SESSION['user']['id_user'] ?? null;
        $ip = (string) $this->app->request()->ip;

        // Journal : déconnexion
        if ($user_id !== null) {
            $auditLog->log((int) $user_id, AuditLog::LOGOUT, null, $ip);
        }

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

    // -------------------------------------------------------------------------
    // Mot de passe oublié — étape 1 : saisie de l'e-mail
    // -------------------------------------------------------------------------

    public function forgotmdp(): void
    {
        if (!empty($_SESSION['user'])) {
            $this->app->redirect('/');
            return;
        }
        $this->app->render('forgot', ['old' => [], 'sent' => false]);
    }

    /**
     * Reçoit le formulaire POST avec l'e-mail, génère un token et envoie l'e-mail.
     * Affiche toujours le même message de succès même si l'e-mail est inconnu
     * (pour ne pas révéler quels comptes existent).
     */
    public function sendResetLink(): void
    {
        $email = trim($this->app->request()->data->email ?? '');

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->app->render('forgot', [
                'old'   => ['email' => $email],
                'error' => "Veuillez saisir une adresse e-mail valide.",
                'sent'  => false,
            ]);
            return;
        }

        try {
            $user = (new User($this->db))->findUserByemail($email);

            if ($user !== null) {
                $tokenModel = new PasswordResetToken($this->db);
                $token      = $tokenModel->create((int) $user['id_user']);
                $this->sendResetEmail($email, $user['nom'], $token);
            }
        } catch (PDOException $e) {
            // On logue silencieusement ; l'utilisateur voit quand même le message générique
            error_log('Password reset PDO error: ' . $e->getMessage());
        } catch (MailerException $e) {
            // Même message qu'en cas de succès : une erreur ici révélerait que le compte existe
            error_log('Password reset mail error: ' . $e->getMessage());
        }

        // Toujours afficher le même message (ne pas révéler si l'e-mail existe)
        $this->app->render('forgot', ['old' => [], 'sent' => true]);
    }

    // -------------------------------------------------------------------------
    // Mot de passe oublié — étape 2 : saisie du nouveau mot de passe
    // -------------------------------------------------------------------------

    public function showReset(): void
    {
        $token = trim($this->app->request()->query['token'] ?? '');

        if ($token === '') {
            $this->app->redirect('/forgot');
            return;
        }

        $row = (new PasswordResetToken($this->db))->findValid($token);

        if ($row === null) {
            $this->app->render('reset_password', [
                'token'   => '',
                'expired' => true,
                'errors'  => [],
            ]);
            return;
        }

        $this->app->render('reset_password', [
            'token'   => $token,
            'expired' => false,
            'errors'  => [],
        ]);
    }

    public function resetPassword(): void
    {
        $token           = trim($this->app->request()->data->token ?? '');
        $newPassword     = $this->app->request()->data->new_password ?? '';
        $confirmPassword = $this->app->request()->data->new_password_confirm ?? '';

        // Validate token first
        $tokenModel = new PasswordResetToken($this->db);
        $row        = $tokenModel->findValid($token);

        if ($token === '' || $row === null) {
            $this->app->render('reset_password', [
                'token'   => '',
                'expired' => true,
                'errors'  => [],
            ]);
            return;
        }

        // Validate passwords
        $errors = [];
        if (mb_strlen($newPassword) < 8) {
            $errors['new_password'] = 'Le mot de passe doit faire au moins 8 caractères.';
        } elseif ($newPassword !== $confirmPassword) {
            $errors['new_password_confirm'] = 'Les mots de passe ne correspondent pas.';
        }

        if (!empty($errors)) {
            $this->app->render('reset_password', [
                'token'   => $token,
                'expired' => false,
                'errors'  => $errors,
            ]);
            return;
        }

        try {
            $user_id = (int) $row['user_id'];
            (new User($this->db))->updatePassword($user_id, $newPassword);
            $tokenModel->markUsed($token);

            // Journal : réinitialisation du mot de passe (jamais le jeton)
            $ip = (string) $this->app->request()->ip;
            (new AuditLog($this->db))->log($user_id, AuditLog::PASSWORD_RESET, "user:$user_id", $ip);

            $this->notifierChangement($user_id);
        } catch (PDOException $e) {
            error_log('Password reset update error: ' . $e->getMessage());
            $this->app->render('reset_password', [
                'token'   => $token,
                'expired' => false,
                'errors'  => ['global' => 'Une erreur est survenue, veuillez réessayer.'],
            ]);
            return;
        }

        $this->app->redirect('/login?reset=1');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Prévient l'utilisateur que son mot de passe a changé, s'il a gardé les notifications.
     */
    private function notifierChangement(int $user_id): void
    {
        $user = (new User($this->db))->findById($user_id);
        if ($user === null || !(new UserPreference($this->db))->findByUser($user_id)['notifications']) {
            return;
        }

        try {
            $this->mailer->sendPasswordChangedEmail($user['email'], $user['nom']);
        } catch (MailerException $e) {
            // Le mot de passe est déjà changé : l'échec de la notification ne bloque rien
            error_log('Password changed mail error: ' . $e->getMessage());
        }
    }

    private function sendResetEmail(string $to, string $nom, string $token): void
    {
        $this->mailer->sendPasswordResetEmail($to, $nom, $token);
    }
}
