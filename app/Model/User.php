<?php

namespace App\Model;

use PDO;
use PDOException;

class User
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array{id_user: int, nom: string, email: string, role: string, email_verified_at: string|null, pending_email: string|null}|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id_user, nom, email, role, email_verified_at, pending_email FROM users WHERE id_user = :id');
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    public function checkEmail(string $email): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM `users` WHERE email = :email');
        $stmt->execute([':email' => $email]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * @param array{nom: string, email: string, password: string, password_confirm: string} $data
     * @return array<string, string>
     */
    public function validateInscription(array $data): array
    {
        $errors = [];

        if ($data['nom'] === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($data['nom']) > 100) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 100 caractères.';
        }

        if ($data['email'] === '') {
            $errors['email'] = "L'e-mail est obligatoire.";
        } elseif (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = "L'e-mail n'est pas valide.";
        } elseif ($this->checkEmail($data['email'])) {
            $errors['email'] = 'Cet e-mail est déjà utilisé.';
        }

        if (mb_strlen($data['password']) < 8) {
            $errors['password'] = 'Le mot de passe doit faire au moins 8 caractères.';
        } elseif ($data['password'] !== $data['password_confirm']) {
            $errors['password_confirm'] = 'Les mots de passe ne correspondent pas.';
        }

        return $errors;
    }


    /**
     * @return array<string, mixed>|null the user (without password_hash), or null if bad credentials
     */
    public function authenticate(string $email, string $password): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id_user, nom, email, role, password_hash, email_verified_at FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user === false || !password_verify($password, $user['password_hash'])) {
            return null;
        }

        unset($user['password_hash']);
        return $user;
    }

    public function register(string $email, string $password, string $nom): int
    {
        $query = 'INSERT INTO users (email, password_hash, nom, created_at, updated_at)
                  VALUES (:email, :password_hash, :nom, :created_at, :updated_at)';
        $now  = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([
            ':email'         => $email,
            ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ':nom'           => $nom,
            ':created_at'    => $now,
            ':updated_at'    => $now,
        ]);
        return (int) $this->pdo->lastInsertId();
    }
    public function updateProfile(int $id_user, string $nom, string $email): void
    {
        $query = 'UPDATE users SET nom = :nom, email = :email, updated_at = :updated_at WHERE id_user = :id_user';
        $now  = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([
            ':nom'           => $nom,
            ':email'         => $email,
            ':updated_at'    => $now,
            ':id_user'       => $id_user,
        ]);
    }
    public function updatePassword(int $id_user ,string $new_password): void
    {
        $query = 'UPDATE users SET password_hash = :password_hash, updated_at = :updated_at WHERE id_user = :id_user';
        $now  = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([
            ':password_hash' => password_hash($new_password, PASSWORD_DEFAULT),
            ':updated_at'    => $now,
            ':id_user'       => $id_user,
        ]);
    }
    /**
     * @return array<int, array{id_user: int, nom: string, email: string, role: string}>
     */
    public function findAll() : array
    {
        $stmt = $this->pdo->prepare('SELECT id_user, nom, email, role FROM users ORDER BY nom');
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    /**
     * @return array<string, mixed>|null
     */
    public function findUserByemail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id_user, nom, email, role FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    public function storeVerificationToken(int $id, string $token, string $expiresAt): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users 
             SET email_verification_token = :token,
                 email_verification_expires_at = :expires,
                 updated_at = :now
             WHERE id_user = :id'
        );
        $stmt->execute([
            ':token'   => $token,
            ':expires' => $expiresAt,
            ':now'     => date('Y-m-d H:i:s'),
            ':id'      => $id,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByVerificationToken(string $token): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id_user, nom, email, email_verified_at, email_verification_expires_at
             FROM users 
             WHERE email_verification_token = :token'
        );
        $stmt->execute([':token' => $token]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function markEmailVerified(int $id): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users 
             SET email_verified_at = :now,
                 email_verification_token = NULL,
                 email_verification_expires_at = NULL,
                 updated_at = :now
             WHERE id_user = :id'
        );
        $stmt->execute([
            ':now' => date('Y-m-d H:i:s'),
            ':id'  => $id,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findUnverifiedByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id_user, nom, email
             FROM users 
             WHERE email = :email AND email_verified_at IS NULL'
        );
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function storePendingEmail(int $id, string $email, string $token, string $expiresAt): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users 
             SET pending_email = :email,
                 pending_email_token = :token,
                 pending_email_token_expires_at = :expires,
                 updated_at = :now
             WHERE id_user = :id'
        );
        $stmt->execute([
            ':email'   => $email,
            ':token'   => $token,
            ':expires' => $expiresAt,
            ':now'     => date('Y-m-d H:i:s'),
            ':id'      => $id,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByPendingEmailToken(string $token): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id_user, nom, email, pending_email, pending_email_token_expires_at
             FROM users 
             WHERE pending_email_token = :token'
        );
        $stmt->execute([':token' => $token]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function confirmPendingEmail(int $id): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users 
             SET email = pending_email,
                 pending_email = NULL,
                 pending_email_token = NULL,
                 pending_email_token_expires_at = NULL,
                 updated_at = :now
             WHERE id_user = :id'
        );
        $stmt->execute([
            ':now' => date('Y-m-d H:i:s'),
            ':id'  => $id,
        ]);
    }

}
