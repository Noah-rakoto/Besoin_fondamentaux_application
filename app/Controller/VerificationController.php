<?php

namespace App\Controller;

use App\Model\AuditLog;
use App\Model\User;
use App\Utils\Flash;
use App\Utils\Mailer;
use flight\Engine;
use flight\database\SimplePdo;
use PHPMailer\PHPMailer\Exception as MailerException;

class VerificationController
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

    public function verifyEmail(string $token): void
    {
        $model = new User($this->db);
        $user  = $model->findByVerificationToken($token);

        if ($user === null) {
            $this->flash->error('Lien de vérification invalide ou déjà utilisé.');
            $this->app->redirect('/login');
            return;
        }

        if ($user['email_verified_at'] !== null) {
            $this->flash->success('Adresse déjà vérifiée.');
            $this->app->redirect('/login');
            return;
        }

        if (strtotime($user['email_verification_expires_at']) < time()) {
            $this->flash->error('Le lien a expiré. Demandez-en un nouveau.');
            $this->app->redirect('/email/resend');
            return;
        }

        $user_id = (int) $user['id_user'];
        $model->markEmailVerified($user_id);

        // Journal : vérification de l'e-mail (jamais le jeton)
        $ip = (string) $this->app->request()->ip;
        (new AuditLog($this->db))->log($user_id, AuditLog::EMAIL_VERIFIED, "user:$user_id", $ip);

        $this->flash->success('Adresse e-mail vérifiée ! Vous pouvez vous connecter.');
        $this->app->redirect('/login?verified=1');
    }

    public function showResend(): void
    {
        $this->app->render('email_resend', []);
    }

    public function resend(): void
    {
        $email = trim($this->app->request()->data->email ?? '');
        $model = new User($this->db);

        $user = $model->findUnverifiedByEmail($email);
        if ($user !== null) {
            $token     = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));
            $model->storeVerificationToken((int) $user['id_user'], $token, $expiresAt);
            try {
                $this->mailer->sendVerificationEmail($email, $user['nom'], $token);
            } catch (MailerException $e) {
                // Même message qu'en cas de succès : une erreur ici révélerait que le compte existe
                error_log('Verification mail error: ' . $e->getMessage());
            }
        }

        $this->flash->success('Si cette adresse existe et n\'est pas encore vérifiée, un e-mail vient d\'être envoyé.');
        $this->app->redirect('/login');
    }

    public function confirmEmailChange(string $token): void
    {
        $model = new User($this->db);
        $user  = $model->findByPendingEmailToken($token);

        if ($user === null) {
            $this->flash->error('Lien invalide ou déjà utilisé.');
            $this->app->redirect('/profile');
            return;
        }

        if (strtotime($user['pending_email_token_expires_at']) < time()) {
            $this->flash->error('Le lien a expiré. Modifiez à nouveau votre e-mail pour en recevoir un nouveau.');
            $this->app->redirect('/profile');
            return;
        }

        $user_id = (int) $user['id_user'];
        $model->confirmPendingEmail($user_id);

        // Journal : changement d'e-mail (jamais le jeton)
        $ip = (string) $this->app->request()->ip;
        (new AuditLog($this->db))->log($user_id, AuditLog::EMAIL_CHANGE, "user:$user_id", $ip);

        $this->flash->success('Votre adresse e-mail a été mise à jour.');
        $this->app->redirect('/profile');
    }
}
