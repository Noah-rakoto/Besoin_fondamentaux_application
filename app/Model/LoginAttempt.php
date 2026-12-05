<?php

namespace App\Model;

use PDO;

class LoginAttempt
{
    public const MAX_ATTEMPTS = 5;
    public const WINDOW = 900; // 15 minutes
    private const PURGE_AFTER = 86400; // 24 hours

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function isLocked(string $email, string $ip, ?int $now = null): bool
    {
        $now = $now ?? time();
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE (email = :email OR ip = :ip) AND attempted_at > :since'
        );
        $stmt->execute([
            ':email' => self::normalize($email),
            ':ip' => $ip,
            ':since' => $now - self::WINDOW,
        ]);

        return (int) $stmt->fetchColumn() >= self::MAX_ATTEMPTS;
    }

    public function recordFailure(string $email, string $ip, ?int $now = null): void
    {
        $now = $now ?? time();

        $this->pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < :old')
            ->execute([':old' => $now - self::PURGE_AFTER]);

        $this->pdo->prepare(
            'INSERT INTO login_attempts (email, ip, attempted_at) VALUES (:email, :ip, :now)'
        )->execute([
            ':email' => self::normalize($email),
            ':ip' => $ip,
            ':now' => $now,
        ]);
    }

    public function clear(string $email): void
    {
        $this->pdo->prepare('DELETE FROM login_attempts WHERE email = :email')
            ->execute([':email' => self::normalize($email)]);
    }

    private static function normalize(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
