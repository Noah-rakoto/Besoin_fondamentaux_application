<?php

namespace App\Model;

use PDO;

class PasswordResetToken
{
    private const EXPIRY_MINUTES = 30;

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Create a new reset token for the given user (invalidates previous ones).
     *
     * @return string the raw hex token to put in the email link
     */
    public function create(int $userId): string
    {
        // Invalidate any existing unused token for this user
        $this->deleteByUserId($userId);

        $token     = bin2hex(random_bytes(32)); // 64-char hex string
        $now       = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', time() + self::EXPIRY_MINUTES * 60);

        $stmt = $this->pdo->prepare(
            'INSERT INTO password_reset_tokens (user_id, token, expires_at, created_at)
             VALUES (:user_id, :token, :expires_at, :created_at)'
        );
        $stmt->execute([
            ':user_id'    => $userId,
            ':token'      => $token,
            ':expires_at' => $expiresAt,
            ':created_at' => $now,
        ]);

        return $token;
    }

    /**
     * Find a valid (not expired, not used) token row.
     *
     * @return array<string, mixed>|null
     */
    public function findValid(string $token): ?array
    {
        $now  = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            'SELECT * FROM password_reset_tokens
             WHERE token = :token
               AND used_at IS NULL
               AND expires_at > :now'
        );
        $stmt->execute([':token' => $token, ':now' => $now]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * Mark a token as used so it cannot be replayed.
     */
    public function markUsed(string $token): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE password_reset_tokens SET used_at = :used_at WHERE token = :token'
        );
        $stmt->execute([':used_at' => date('Y-m-d H:i:s'), ':token' => $token]);
    }

    /**
     * Delete all tokens for a user (called before creating a fresh one).
     */
    public function deleteByUserId(int $userId): void
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM password_reset_tokens WHERE user_id = :user_id'
        );
        $stmt->execute([':user_id' => $userId]);
    }

    /**
     * Remove expired tokens (housekeeping, can be called periodically).
     */
    public function purgeExpired(): void
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM password_reset_tokens WHERE expires_at < :now'
        );
        $stmt->execute([':now' => date('Y-m-d H:i:s')]);
    }
}
