<?php

namespace App\Model;

use PDO;

/**
 * Table `dh_detail` (id_detail, id_historique, champ, ancienne_valeur, nouvelle_valeur).
 * Une ligne par champ modifié lors d'une action de l'historique.
 */
class DhDetail
{
    /** Champs suivis dans l'historique. */
    public const CHAMPS = ['category', 'amount', 'label', 'date_depense'];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function create(int $id_historique, string $champ, ?string $ancienne_valeur, ?string $nouvelle_valeur): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO dh_detail (id_historique, champ, ancienne_valeur, nouvelle_valeur)
                                     VALUES (:id_historique, :champ, :ancienne, :nouvelle)');
        $stmt->execute([
            ':id_historique' => $id_historique,
            ':champ' => $champ,
            ':ancienne' => $ancienne_valeur,
            ':nouvelle' => $nouvelle_valeur,
        ]);
    }

    /**
     * @return array<int, array{id_detail: int, id_historique: int, champ: string, ancienne_valeur: string|null, nouvelle_valeur: string|null}>
     */
    public function findByHistorique(int $id_historique): array
    {
        $stmt = $this->pdo->prepare('SELECT id_detail, id_historique, champ, ancienne_valeur, nouvelle_valeur
                                     FROM dh_detail
                                     WHERE id_historique = :id
                                     ORDER BY id_detail');
        $stmt->execute([':id' => $id_historique]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
