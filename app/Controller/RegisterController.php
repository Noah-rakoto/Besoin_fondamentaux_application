<?php
namespace App\Controller;

use App\Model\User;
use App\Utils\Flash;
use App\Utils\Mailer;
use flight\Engine;
use flight\database\SimplePdo;
use PDOException;
use PHPMailer\PHPMailer\Exception as MailerException;

class RegisterController
{
    protected Engine $app;  
    protected SimplePdo $db;
    protected Mailer $mailer;
    protected Flash $flash;

    public function __construct(Engine $app, SimplePdo $db, Mailer $mailer, Flash $flash)
    {
        $this->app = $app;
        $this->db  = $db;
        $this->mailer = $mailer;
        $this->flash = $flash;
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
                $userId = $userModel->register($form['email'], $form['password'], $form['nom']);
                
                $token     = bin2hex(random_bytes(32));
                $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));
                $userModel->storeVerificationToken($userId, $token, $expiresAt);
                
                try {
                    $this->mailer->sendVerificationEmail($form['email'], $form['nom'], $token);
                } catch (MailerException $e) {
                    // Le compte existe déjà : proposer de renvoyer l'e-mail au lieu d'afficher une erreur
                    error_log('Verification mail error: ' . $e->getMessage());
                    $this->flash->error('Votre compte est créé, mais l\'e-mail de vérification n\'a pas pu être envoyé. Demandez-en un nouveau ci-dessous.');
                    $this->app->redirect('/email/resend');
                    return;
                }

                $this->flash->success('Un e-mail de vérification vient de vous être envoyé.');
                $this->app->redirect('/login?check_email=1');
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
