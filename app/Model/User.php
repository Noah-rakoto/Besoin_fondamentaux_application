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

    public function checkEmail(string $email): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM `users` WHERE email = :email');
        $stmt->execute([':email' => $email]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function authenticate(string $email, string $password): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id_user, nom, email, role, password_hash from users where email = :email');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return null;
        }
        unset($user['password_hash']);
        return $user;
    }

    public function register(string $email, string $password, string $nom): void
    {
        $query = 'INSERT INTO users (email, password_hash, nom) VALUES (:email, :password_hash, :nom)';
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([
            ':email'    => $email,
            ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ':nom' => $nom,
        ]);
    }
}
