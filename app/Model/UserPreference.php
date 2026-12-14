<?php

namespace App\Model;

use PDO;

/**
 * Table `user_preference` (id_user, langue, notifications, updated_at).
 * Pas de ligne = l'utilisateur n'a rien choisi : valeurs par défaut.
 */
class UserPreference
{
    /** Valeurs par défaut (les mêmes que dans schema.sql). */
    public const DEFAUT = ['langue' => 'fr', 'notifications' => true];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array{langue: string, notifications: bool}
     */
    public function findByUser(int $id_user): array
    {
        $stmt = $this->pdo->prepare('SELECT langue, notifications FROM user_preference WHERE id_user = :id_user');
        $stmt->execute([':id_user' => $id_user]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return self::DEFAUT;
        }

        return ['langue' => (string) $row['langue'], 'notifications' => (int) $row['notifications'] === 1];
    }

    /**
     * Crée ou remplace les préférences de l'utilisateur.
     * La langue doit avoir été vérifiée avec Traduction::estLangue().
     */
    public function enregistrer(int $id_user, string $langue, bool $notifications): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO user_preference (id_user, langue, notifications, updated_at)
                                     VALUES (:id_user, :langue, :notifications, :updated_at)
                                     ON CONFLICT (id_user) DO UPDATE
                                     SET langue = excluded.langue, notifications = excluded.notifications,
                                         updated_at = excluded.updated_at');
        $stmt->execute([
            ':id_user' => $id_user,
            ':langue' => $langue,
            ':notifications' => $notifications ? 1 : 0,
            ':updated_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
