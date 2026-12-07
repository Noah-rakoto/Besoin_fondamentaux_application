<?php

namespace App\Model;

use PDO;

/**
 * Table `depense_historique` (id_historique, id_depense, id_user, id_action, created_at).
 * Une ligne par action sur une dépense : qui, quand, quoi.
 */
class DepenseHistorique
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Écrit une ligne dans l'historique d'une dépense (+ une ligne de détail par champ modifié).
     *
     * $avant / $apres : valeurs des champs suivis (DhDetail::CHAMPS : category, amount, label, date_depense).
     *  - creation     : $avant = [], $apres = nouvelles valeurs
     *  - modification : $avant = valeurs en base, $apres = valeurs envoyées
     *                   → aucune ligne écrite si rien n'a changé
     *  - suppression / restauration : $avant = $apres = [] (aucun détail)
     *
     * À appeler dans la même transaction que l'écriture sur `depense`.
     *
     * @param array<string, scalar|null> $avant
     * @param array<string, scalar|null> $apres
     */
    public function enregistrer(int $id_depense, int $id_user, string $action, array $avant = [], array $apres = []): void
    {
        // Champs réellement modifiés : [champ => [ancienne, nouvelle]]
        $changements = [];
        foreach (DhDetail::CHAMPS as $champ) {
            if (!array_key_exists($champ, $avant) && !array_key_exists($champ, $apres)) {
                continue;
            }
            $ancienne = isset($avant[$champ]) ? (string) $avant[$champ] : null;
            $nouvelle = isset($apres[$champ]) ? (string) $apres[$champ] : null;
            if ($champ === 'amount' && $ancienne !== null && $nouvelle !== null && (float) $ancienne === (float) $nouvelle) {
                continue; // "120" et "120.0" : même montant
            }
            if ($ancienne !== $nouvelle) {
                $changements[$champ] = [$ancienne, $nouvelle];
            }
        }

        if ($action === Action::MODIFICATION && $changements === []) {
            return;
        }

        $id_action = (new Action($this->pdo))->findIdByNom($action);
        if ($id_action === null) {
            throw new \InvalidArgumentException("Action d'historique inconnue : $action");
        }

        $id_historique = $this->create($id_depense, $id_user, $id_action);

        $detail = new DhDetail($this->pdo);
        foreach ($changements as $champ => [$ancienne, $nouvelle]) {
            $detail->create($id_historique, $champ, $ancienne, $nouvelle);
        }
    }

    /**
     * Enregistre une action et renvoie l'id_historique créé
     * (à passer ensuite à DhDetail::create pour chaque champ modifié).
     */
    public function create(int $id_depense, int $id_user, int $id_action): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO depense_historique (id_depense, id_user, id_action, created_at)
                                     VALUES (:id_depense, :id_user, :id_action, :created_at)');
        $stmt->execute([
            ':id_depense' => $id_depense,
            ':id_user' => $id_user,
            ':id_action' => $id_action,
            ':created_at' => date('Y-m-d H:i:s'),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Historique d'une dépense, le plus récent en premier, avec le nom de l'action et de l'utilisateur.
     *
     * @return array<int, array{id_historique: int, id_depense: int, id_user: int, user_nom: string, action: string, created_at: string}>
     */
    public function findByDepense(int $id_depense): array
    {
        $stmt = $this->pdo->prepare('SELECT h.id_historique, h.id_depense, h.id_user, u.nom AS user_nom,
                                            a.nom AS action, h.created_at
                                     FROM depense_historique h
                                     JOIN actions a ON a.id_action = h.id_action
                                     JOIN users u ON u.id_user = h.id_user
                                     WHERE h.id_depense = :id_depense
                                     ORDER BY h.created_at DESC, h.id_historique DESC');
        $stmt->execute([':id_depense' => $id_depense]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array{id_historique: int, id_depense: int, id_user: int, id_action: int, created_at: string}|null
     */
    public function findById(int $id_historique): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id_historique, id_depense, id_user, id_action, created_at
                                     FROM depense_historique WHERE id_historique = :id');
        $stmt->execute([':id' => $id_historique]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }
}
