<?php

namespace App\Utils;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

/**
 * Envoi des e-mails. Les liens utilisent app.url (APP_URL), l'adresse complète du site.
 * Chaque méthode send… lève une Exception de PHPMailer si l'envoi échoue : à attraper dans le contrôleur.
 */
class Mailer
{
    public function __construct(private Config $config) {}

    private function build(): PHPMailer
    {
        $mail = new PHPMailer(true);
        
        // Configuration SMTP
        $mail->isSMTP();
        $mail->Host       = (string) $this->config->get('mail.host', 'localhost');
        $mail->Port       = (int) $this->config->get('mail.port', 587);
        $mail->SMTPAuth   = true;
        $mail->Username   = (string) $this->config->get('mail.user', '');
        $mail->Password   = (string) $this->config->get('mail.password', '');
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet    = 'UTF-8';
        
        // Expéditeur
        $mail->setFrom(
            (string) $this->config->get('mail.from_address', 'noreply@example.com'),
            (string) $this->config->get('mail.from_name', 'Suivi de dépenses')
        );
        
        return $mail;
    }

    public function sendVerificationEmail(string $to, string $name, string $token): void
    {
        $link = rtrim((string) $this->config->get('app.url'), '/') . '/email/verify/' . $token;
        
        $mail = $this->build();
        $mail->addAddress($to, $name);
        $mail->Subject = 'Vérifiez votre adresse e-mail';
        $mail->isHTML(true);
        $safeName = htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeLink = htmlspecialchars($link, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $mail->Body = '<p>Bonjour ' . $safeName . ',</p>'
                    . '<p>Cliquez sur ce lien pour vérifier votre adresse e-mail :</p>'
                    . '<p><a href="' . $safeLink . '">Vérifier mon adresse e-mail</a></p>'
                    . '<p>Le lien expire dans 24 heures.</p>'
                    . '<p>Si vous n\'avez pas créé de compte, ignorez cet e-mail.</p>';
        $mail->AltBody = "Bonjour $name,\n\n"
                       . "Cliquez sur ce lien pour vérifier votre adresse e-mail :\n"
                       . "$link\n\n"
                       . "Le lien expire dans 24 heures.\n\n"
                       . "Si vous n'avez pas créé de compte, ignorez cet e-mail.";
        
        $mail->send();
    }

    public function sendEmailChangeVerification(string $to, string $name, string $token): void
    {
        $link = rtrim((string) $this->config->get('app.url'), '/') . '/email/confirm/' . $token;
        
        $mail = $this->build();
        $mail->addAddress($to, $name);
        $mail->Subject = 'Confirmez votre nouvelle adresse e-mail';
        $mail->isHTML(true);
        $safeName = htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeLink = htmlspecialchars($link, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $mail->Body = '<p>Bonjour ' . $safeName . ',</p>'
                    . '<p>Cliquez sur ce lien pour confirmer votre nouvelle adresse e-mail :</p>'
                    . '<p><a href="' . $safeLink . '">Confirmer ma nouvelle adresse e-mail</a></p>'
                    . '<p>Le lien expire dans 24 heures.</p>'
                    . '<p>Si vous n\'êtes pas à l\'origine de cette demande, ignorez cet e-mail.</p>';
        $mail->AltBody = "Bonjour $name,\n\n"
                       . "Cliquez sur ce lien pour confirmer votre nouvelle adresse e-mail :\n"
                       . "$link\n\n"
                       . "Le lien expire dans 24 heures.\n\n"
                       . "Si vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail.";
        
        $mail->send();
    }

    public function sendPasswordResetEmail(string $to, string $name, string $token): void
    {
        $link = rtrim((string) $this->config->get('app.url'), '/') . '/reset-password?token=' . urlencode($token);
        
        $mail = $this->build();
        $mail->addAddress($to, $name);
        $mail->Subject = 'Réinitialisation de votre mot de passe';
        $mail->isHTML(true);
        $safeName = htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeLink = htmlspecialchars($link, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $mail->Body = '<p>Bonjour ' . $safeName . ',</p>'
                    . '<p>Vous avez demandé la réinitialisation de votre mot de passe.</p>'
                    . '<p>Cliquez sur ce lien pour réinitialiser votre mot de passe :</p>'
                    . '<p><a href="' . $safeLink . '">Réinitialiser mon mot de passe</a></p>'
                    . '<p><strong>Ce lien expire dans 30 minutes.</strong></p>'
                    . '<p>Si vous n\'êtes pas à l\'origine de cette demande, ignorez cet e-mail. Votre mot de passe actuel reste inchangé.</p>';
        $mail->AltBody = "Bonjour $name,\n\n"
                       . "Vous avez demandé la réinitialisation de votre mot de passe.\n\n"
                       . "Cliquez sur ce lien pour réinitialiser votre mot de passe :\n"
                       . "$link\n\n"
                       . "Ce lien expire dans 30 minutes.\n\n"
                       . "Si vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail. Votre mot de passe actuel reste inchangé.";
        
        $mail->send();
    }

    /**
     * Notification facultative (préférence de l'utilisateur).
     */
    public function sendPasswordChangedEmail(string $to, string $name): void
    {
        $link = rtrim((string) $this->config->get('app.url'), '/') . '/forgot';
        
        $mail = $this->build();
        $mail->addAddress($to, $name);
        $mail->Subject = 'Votre mot de passe a été modifié';
        $mail->isHTML(true);
        $safeName = htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeLink = htmlspecialchars($link, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $mail->Body = '<p>Bonjour ' . $safeName . ',</p>'
                    . '<p>Le mot de passe de votre compte vient d\'être modifié.</p>'
                    . '<p>Si vous n\'êtes pas à l\'origine de ce changement, <a href="' . $safeLink . '">réinitialisez votre mot de passe</a>.</p>';
        $mail->AltBody = "Bonjour $name,\n\n"
                       . "Le mot de passe de votre compte vient d'être modifié.\n\n"
                       . "Si vous n'êtes pas à l'origine de ce changement, réinitialisez votre mot de passe :\n"
                       . "$link";
        
        $mail->send();
    }
}
