<?php
namespace App\Controller;

use App\Model\AuditLog;
use App\Model\LoginAttempt;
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
        $this->db = $db;
    }

    public function showLogin(): void
    {
        if (!empty($_SESSION['user'])) {
            $this->app->redirect('/');
            return;
        }
        $this->app->render('login', [
            'error' => null,
            'old' => [],
            'registered' => ($this->app->request()->query['registered'] ?? null) === '1',
        ]);
    }

    public function login(): void
    {
        $email = trim($this->app->request()->data->email ?? '');
        $password = $this->app->request()->data->password ?? '';
        $ip = (string) $this->app->request()->ip;
        $attempts = new LoginAttempt($this->db);
        $auditLog = new AuditLog($this->db);

        try {
            // Checked before the password, so a blocked attacker learns nothing
            if ($attempts->isLocked($email, $ip)) {
                // Journal : tentative de connexion bloquée
                $auditLog->log(null, AuditLog::LOGIN_FAILED, "email:$email (locked)", $ip);
                
                $this->app->response()->status(429);
                $this->app->render('login', [
                    'error' => 'Trop de tentatives de connexion. Réessayez dans 15 minutes.',
                    'old' => ['email' => $email],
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
                'old' => ['email' => $email],
            ]);
            return;
        }

        if ($user === null) {
            $this->app->response()->status(422);
            $this->app->render('login', [
                'error' => "L'e-mail ou le mot de passe est incorrect.",
                'old' => ['email' => $email],
            ]);
            return;
        }

        session_regenerate_id(true);
        // Session contract: user = {id_user, nom, role}
        $_SESSION['user'] = [
            'id_user' => (int) $user['id_user'],
            'nom' => $user['nom'],
            'role' => $user['role'],
        ];
        // Admin → tableau de bord, utilisateur → ses dépenses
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

}
