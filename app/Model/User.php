<?php

namespace app\model;

use PDO;
use PDOException;

class User
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function authenticate(string $email, string $password)
    {
        $stmt = $this->pdo->prepare('SELECT id_user, email, role, password_hash from users where email = :email');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return null;
        }
        unset($user['password']);
        return $user;
    }
}
