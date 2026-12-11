<?php
namespace App\Controller;

use App\Model\AuditLog;
use App\Model\LoginAttempt;
use App\Model\PasswordResetToken;
use App\Model\User;
use App\Utils\Config;
use flight\Engine;
use flight\database\SimplePdo;
use PDOException;

class AuthController
{
    protected Engine $app;
    protected SimplePdo $db;
    protected Config $config;

    public function __construct(Engine $app, SimplePdo $db, Config $config)
    {
        $this->app    = $app;
        $this->db     = $db;
        $this->config = $config;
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
            (new User($this->db))->updatePassword((int) $row['user_id'], $newPassword);
            $tokenModel->markUsed($token);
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

    private function sendResetEmail(string $to, string $nom, string $token): void
    {
        $baseUrl  = rtrim($this->config->baseUrl(), '/');
        $link     = $baseUrl . '/reset-password?token=' . urlencode($token);
        $subject  = 'Réinitialisation de votre mot de passe';

        $body  = "Bonjour {$nom},\n\n";
        $body .= "Vous avez demandé la réinitialisation de votre mot de passe.\n\n";
        $body .= "Cliquez sur ce lien (valable 30 minutes) :\n{$link}\n\n";
        $body .= "Si vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail.\n\n";
        $body .= "Cordialement,\nL'équipe";

        $headers  = "From: noreply@" . ($_SERVER['HTTP_HOST'] ?? 'localhost') . "\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

        $sent = mail($to, $subject, $body, $headers);

        // En développement, si mail() échoue, on écrit le lien dans les logs
        if (!$sent) {
            error_log("[PASSWORD RESET] Token link for {$to} : {$link}");
        }
    }
}
