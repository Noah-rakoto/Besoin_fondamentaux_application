<?php

namespace App\Model;

use PDO;

/**
 * Journal des actions sensibles (connexions, suppressions, changements de rôle, etc.)
 * Table `audit_log` (id_log, user_id, action, target, ip_address, created_at).
 */
class AuditLog
{
    // Actions journalisées
    public const LOGIN_FAILED = 'LOGIN_FAILED';
    public const LOGIN_SUCCESS = 'LOGIN_SUCCESS';
    public const LOGOUT = 'LOGOUT';
    public const DELETE_SOFT = 'DELETE_SOFT';
    public const DELETE_HARD = 'DELETE_HARD';
    public const RESTORE = 'RESTORE';
    public const ROLE_CHANGE = 'ROLE_CHANGE';
    public const CATEGORY_DELETE = 'CATEGORY_DELETE';
    public const CATEGORY_CREATE = 'CATEGORY_CREATE';
    public const CATEGORY_UPDATE = 'CATEGORY_UPDATE';
    public const PASSWORD_RESET = 'PASSWORD_RESET';
    public const PASSWORD_CHANGE = 'PASSWORD_CHANGE';
    public const EMAIL_VERIFIED = 'EMAIL_VERIFIED';
    public const EMAIL_CHANGE = 'EMAIL_CHANGE';

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Enregistre une action dans le journal.
     *
     * @param int|null $user_id ID de l'utilisateur (null si action anonyme)
     * @param string $action Type d'action (constantes de cette classe)
     * @param string|null $target Cible de l'action (ex: 'depense:42', 'user:5')
     * @param string|null $ip_address Adresse IP
     */
    public function log(?int $user_id, string $action, ?string $target = null, ?string $ip_address = null): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO audit_log (user_id, action, target, ip_address, created_at)
                                     VALUES (:user_id, :action, :target, :ip_address, :created_at)');
        $stmt->execute([
            ':user_id' => $user_id,
            ':action' => $action,
            ':target' => $target,
            ':ip_address' => $ip_address,
            ':created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Récupère les logs avec pagination et filtres optionnels.
     *
     * @param int $limit Nombre de logs par page
     * @param int $offset Décalage pour la pagination
     * @param string|null $action_filter Filtre par action
     * @param int|null $user_filter Filtre par utilisateur
     * @param string|null $date_debut Filtre par date de début (Y-m-d)
     * @param string|null $date_fin Filtre par date de fin (Y-m-d)
     * @return array<int, array{id_log: int, user_id: int|null, user_nom: string|null, action: string, target: string|null, ip_address: string|null, created_at: string}>
     */
    public function findPage(
        int $limit,
        int $offset,
        ?string $action_filter = null,
        ?int $user_filter = null,
        ?string $date_debut = null,
        ?string $date_fin = null
    ): array {
        $where = [];
        $params = [];

        if ($action_filter !== null && $action_filter !== '') {
            $where[] = 'a.action = :action';
            $params[':action'] = $action_filter;
        }

        if ($user_filter !== null && $user_filter > 0) {
            $where[] = 'a.user_id = :user_id';
            $params[':user_id'] = $user_filter;
        }

        if ($date_debut !== null && $date_debut !== '') {
            $where[] = 'DATE(a.created_at) >= :date_debut';
            $params[':date_debut'] = $date_debut;
        }

        if ($date_fin !== null && $date_fin !== '') {
            $where[] = 'DATE(a.created_at) <= :date_fin';
            $params[':date_fin'] = $date_fin;
        }

        $whereClause = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT a.id_log, a.user_id, u.nom AS user_nom, a.action, a.target, a.ip_address, a.created_at
                FROM audit_log a
                LEFT JOIN users u ON u.id_user = a.user_id
                $whereClause
                ORDER BY a.created_at DESC, a.id_log DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Compte le nombre total de logs (avec filtres optionnels).
     *
     * @param string|null $action_filter Filtre par action
     * @param int|null $user_filter Filtre par utilisateur
     * @param string|null $date_debut Filtre par date de début (Y-m-d)
     * @param string|null $date_fin Filtre par date de fin (Y-m-d)
     */
    public function count(
        ?string $action_filter = null,
        ?int $user_filter = null,
        ?string $date_debut = null,
        ?string $date_fin = null
    ): int {
        $where = [];
        $params = [];

        if ($action_filter !== null && $action_filter !== '') {
            $where[] = 'action = :action';
            $params[':action'] = $action_filter;
        }

        if ($user_filter !== null && $user_filter > 0) {
            $where[] = 'user_id = :user_id';
            $params[':user_id'] = $user_filter;
        }

        if ($date_debut !== null && $date_debut !== '') {
            $where[] = 'DATE(created_at) >= :date_debut';
            $params[':date_debut'] = $date_debut;
        }

        if ($date_fin !== null && $date_fin !== '') {
            $where[] = 'DATE(created_at) <= :date_fin';
            $params[':date_fin'] = $date_fin;
        }

        $whereClause = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT COUNT(*) FROM audit_log $whereClause";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Récupère toutes les actions distinctes enregistrées.
     *
     * @return array<int, string>
     */
    public function findDistinctActions(): array
    {
        $stmt = $this->pdo->prepare('SELECT DISTINCT action FROM audit_log ORDER BY action');
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
