<?php

namespace App\Model;

use PDO;

/**
 * Table `actions` (id_action, nom).
 * Valeurs : creation, modification, suppression, restauration.
 */
class Action
{
    public const CREATION = 'creation';
    public const MODIFICATION = 'modification';
    public const SUPPRESSION = 'suppression';
    public const RESTAURATION = 'restauration';

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<int, array{id_action: int, nom: string}>
     */
    public function findAll(): array
    {
        $stmt = $this->pdo->prepare('SELECT id_action, nom FROM actions ORDER BY id_action');
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * id d'une action à partir de son nom (null si inconnue).
     */
    public function findIdByNom(string $nom): ?int
    {
        $stmt = $this->pdo->prepare('SELECT id_action FROM actions WHERE nom = :nom');
        $stmt->execute([':nom' => $nom]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }
}
