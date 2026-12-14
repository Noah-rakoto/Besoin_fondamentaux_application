<?php

namespace App\Model;

use PDO;

/**
 * Table `depense` (id_depense, id_user, id_category, amount, label, date_depense, cle_envoi, created_at, updated_at, deleted_at).
 * deleted_at non NULL = dépense dans la corbeille.
 *
 * Les méthodes prennent $id_user : un utilisateur ne voit / modifie / supprime que ses propres dépenses.
 * Exceptions, réservées à l'admin : le tableau de bord, findAllDeleted() et supprimerDefinitivement().
 */
class Depense
{
    private PDO $pdo;

    private Util $util;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->util = new Util($pdo);
    }

    const SORTABLE = [
        'date' => 'd.date_depense',
        'label' => 'd.label',
        'category' => 'c.name',
        'amount' => 'd.amount',
    ];
    /**
     * Expenses of one user, newest first, with the category name.
     *
     * @return array<int, array{id_depense: int, id_category: int, category: string, amount: float, label: string, date_depense: string}>
     */
    public function findAllByUser(int $id_user): array
    {
        $stmt = $this->pdo->prepare('SELECT d.id_depense, d.id_category, c.name AS category, d.amount, d.label, d.date_depense
                                     FROM depense d
                                     JOIN categories c ON c.id_category = d.id_category
                                     WHERE d.id_user = :id_user AND d.deleted_at IS NULL
                                     ORDER BY d.date_depense DESC, d.id_depense DESC');
        $stmt->execute([':id_user' => $id_user]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * One expense, only if it belongs to this user (null otherwise).
     *
     * @return array{id_depense: int, id_category: int, category: string, amount: float, label: string, date_depense: string}|null
     */
    public function findById(int $id_depense, int $id_user): ?array
    {
        $stmt = $this->pdo->prepare('SELECT d.id_depense, d.id_category, c.name AS category, d.amount, d.label, d.date_depense
                                     FROM depense d
                                     JOIN categories c ON c.id_category = d.id_category
                                     WHERE d.id_depense = :id AND d.id_user = :id_user AND d.deleted_at IS NULL');
        $stmt->execute([':id' => $id_depense, ':id_user' => $id_user]);
        $depense = $stmt->fetch(PDO::FETCH_ASSOC);

        return $depense === false ? null : $depense;
    }

    /**
     * Valide une saisie de dépense (création ou modification).
     *
     * @param array{id_category: string, amount: string, label: string, date_depense: string} $saisie  valeurs trimées
     * @return array<string, string>  messages par champ (vide = tout est valide)
     */
    public function valider(array $saisie): array
    {
        $errors = [];

        if ($saisie['label'] === '') {
            $errors['label'] = 'Le libellé est obligatoire.';
        } elseif (mb_strlen($saisie['label']) > 255) {
            $errors['label'] = 'Le libellé ne doit pas dépasser 255 caractères.';
        }

        if ($saisie['amount'] === '' || !is_numeric($saisie['amount'])) {
            $errors['amount'] = 'Le montant doit être un nombre.';
        } elseif ((float) $saisie['amount'] < 0) {
            $errors['amount'] = 'Le montant doit être positif ou nul.';
        }

        if (!Util::estDate($saisie['date_depense'])) {
            $errors['date_depense'] = 'La date est invalide.';
        }

        if ((new Categories($this->pdo))->findById((int) $saisie['id_category']) === null) {
            $errors['id_category'] = 'Choisissez une catégorie existante.';
        }

        return $errors;
    }

    /**
     * Crée une dépense ET sa ligne « creation » dans l'historique (les deux ou rien).
     * La saisie doit avoir été validée avec valider().
     * $cle_envoi déjà reçue (nouvel essai) : rien n'est créé, renvoie la dépense existante.
     *
     * @param array{id_category: string, amount: string, label: string, date_depense: string} $saisie
     * @return int id_depense créé (ou existant)
     */
    public function creer(int $id_user, array $saisie, ?string $cle_envoi = null): int
    {
        $existante = $this->findByCleEnvoi($id_user, $cle_envoi);
        if ($existante !== null) {
            return (int) $existante['id_depense'];
        }

        $apres = $this->valeursSuivies($saisie);

        $this->pdo->beginTransaction();
        try {
            $id_depense = $this->create(
                $id_user,
                (int) $saisie['id_category'],
                (float) $saisie['amount'],
                $saisie['label'],
                $saisie['date_depense'],
                $cle_envoi
            );
            (new DepenseHistorique($this->pdo))->enregistrer($id_depense, $id_user, Action::CREATION, [], $apres);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();

            // Deux envois en même temps : la contrainte UNIQUE a refusé le second, le premier est enregistré
            $existante = $this->findByCleEnvoi($id_user, $cle_envoi);
            if ($existante !== null) {
                return (int) $existante['id_depense'];
            }
            throw $e;
        }

        return $id_depense;
    }

    /**
     * Dépense déjà créée avec cette clé (même dans la corbeille), null si la clé n'a jamais servi.
     *
     * @return array{id_depense: int, id_category: int, amount: float, label: string, date_depense: string}|null
     */
    public function findByCleEnvoi(int $id_user, ?string $cle_envoi): ?array
    {
        if ($cle_envoi === null) {
            return null;
        }

        $stmt = $this->pdo->prepare('SELECT id_depense, id_category, amount, label, date_depense
                                     FROM depense WHERE id_user = :id_user AND cle_envoi = :cle_envoi');
        $stmt->execute([':id_user' => $id_user, ':cle_envoi' => $cle_envoi]);
        $depense = $stmt->fetch(PDO::FETCH_ASSOC);

        return $depense === false ? null : $depense;
    }

    /**
     * Modifie une dépense ET écrit les champs changés dans l'historique (les deux ou rien).
     * La saisie doit avoir été validée avec valider().
     *
     * @param array{id_depense: int, id_category: int, category: string, amount: float, label: string, date_depense: string} $depense  dépense actuelle (findById)
     * @param array{id_category: string, amount: string, label: string, date_depense: string} $saisie
     */
    public function modifier(array $depense, int $id_user, array $saisie): void
    {
        $avant = [
            'category' => $depense['category'],
            'amount' => $depense['amount'],
            'label' => $depense['label'],
            'date_depense' => $depense['date_depense'],
        ];
        $apres = $this->valeursSuivies($saisie);

        $this->pdo->beginTransaction();
        try {
            $this->update(
                (int) $depense['id_depense'],
                $id_user,
                (int) $saisie['id_category'],
                (float) $saisie['amount'],
                $saisie['label'],
                $saisie['date_depense']
            );
            (new DepenseHistorique($this->pdo))->enregistrer((int) $depense['id_depense'], $id_user, Action::MODIFICATION, $avant, $apres);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Valeurs d'une saisie telles qu'on les écrit dans l'historique (catégorie par son nom).
     *
     * @param array{id_category: string, amount: string, label: string, date_depense: string} $saisie
     * @return array{category: string|null, amount: float, label: string, date_depense: string}
     */
    private function valeursSuivies(array $saisie): array
    {
        $categorie = (new Categories($this->pdo))->findById((int) $saisie['id_category']);

        return [
            'category' => $categorie['name'] ?? null,
            'amount' => (float) $saisie['amount'],
            'label' => $saisie['label'],
            'date_depense' => $saisie['date_depense'],
        ];
    }

    /**
     * @return int id_depense créé
     */
    public function create(int $id_user, int $id_category, float $amount, string $label, string $date_depense, ?string $cle_envoi = null): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('INSERT INTO depense (id_user, id_category, amount, label, date_depense, cle_envoi, created_at, updated_at)
                                     VALUES (:id_user, :id_category, :amount, :label, :date_depense, :cle_envoi, :created_at, :updated_at)');
        $stmt->execute([
            ':id_user' => $id_user,
            ':id_category' => $id_category,
            ':amount' => $amount,
            ':label' => $label,
            ':date_depense' => $date_depense,
            ':cle_envoi' => $cle_envoi,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id_depense, int $id_user, int $id_category, float $amount, string $label, string $date_depense): void
    {
        $stmt = $this->pdo->prepare('UPDATE depense
                                     SET id_category = :id_category, amount = :amount, label = :label,
                                         date_depense = :date_depense, updated_at = :updated_at
                                     WHERE id_depense = :id AND id_user = :id_user');
        $stmt->execute([
            ':id_category' => $id_category,
            ':amount' => $amount,
            ':label' => $label,
            ':date_depense' => $date_depense,
            ':updated_at' => date('Y-m-d H:i:s'),
            ':id' => $id_depense,
            ':id_user' => $id_user,
        ]);
    }

    /**
     * Suppression logique : remplit deleted_at (la dépense part dans la corbeille).
     *
     * @return bool false si la dépense n'existe pas, est déjà dans la corbeille ou appartient à un autre utilisateur
     */
    public function delete(int $id_depense, int $id_user): bool
    {
        $stmt = $this->pdo->prepare('UPDATE depense SET deleted_at = :now WHERE id_depense = :id AND id_user = :id_user AND deleted_at IS NULL');
        $stmt->execute([':now' => date('Y-m-d H:i:s'), ':id' => $id_depense, ':id_user' => $id_user]);

        return $stmt->rowCount() > 0;
    }
    /**
     * Exécute $ecriture puis, si elle a touché une ligne, écrit $action dans l'historique.
     * Le tout dans une transaction.
     *
     * @param callable(): bool $ecriture
     */
    private function ecrireAvecHistorique(int $id_depense, int $id_user, string $action, callable $ecriture): bool
    {
        $this->pdo->beginTransaction();
        try {
            if (!$ecriture()) {
                $this->pdo->rollBack();
                return false;
            }
            (new DepenseHistorique($this->pdo))->enregistrer($id_depense, $id_user, $action);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return true;
    }

    /**
     * Met la dépense à la corbeille ET écrit « suppression » dans l'historique (les deux ou rien).
     *
     * @return bool false si rien n'a été supprimé (dépense absente, déjà supprimée ou d'un autre utilisateur)
     */
    public function supprimer(int $id_depense, int $id_user): bool
    {
        return $this->ecrireAvecHistorique($id_depense, $id_user, Action::SUPPRESSION, function () use ($id_depense, $id_user): bool {
            return $this->delete($id_depense, $id_user);
        });
    }

    /**
     * Sort la dépense de la corbeille ET écrit « restauration » dans l'historique (les deux ou rien).
     *
     * @return bool false si la dépense n'est pas dans la corbeille de cet utilisateur
     */
    public function restaurer(int $id_depense, int $id_user): bool
    {
        return $this->ecrireAvecHistorique($id_depense, $id_user, Action::RESTAURATION, function () use ($id_depense, $id_user): bool {
            $stmt = $this->pdo->prepare('UPDATE depense SET deleted_at = NULL
                                         WHERE id_depense = :id AND id_user = :id_user AND deleted_at IS NOT NULL');
            $stmt->execute([':id' => $id_depense, ':id_user' => $id_user]);

            return $stmt->rowCount() > 0;
        });
    }

    /**
     * Suppression définitive d'une dépense qui est dans la corbeille, avec son historique.
     * L'historique est effacé explicitement : SQLite n'applique ON DELETE CASCADE
     * que si PRAGMA foreign_keys est activé.
     * Ne vérifie pas le propriétaire : à appeler seulement depuis une route réservée à l'admin.
     *
     * @return bool false si la dépense n'est pas dans la corbeille
     */
    public function supprimerDefinitivement(int $id_depense): bool
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT 1 FROM depense
                                         WHERE id_depense = :id AND deleted_at IS NOT NULL');
            $stmt->execute([':id' => $id_depense]);
            if ($stmt->fetchColumn() === false) {
                $this->pdo->rollBack();
                return false;
            }

            $this->pdo->prepare('DELETE FROM dh_detail WHERE id_historique IN
                                   (SELECT id_historique FROM depense_historique WHERE id_depense = :id)')
                ->execute([':id' => $id_depense]);
            $this->pdo->prepare('DELETE FROM depense_historique WHERE id_depense = :id')
                ->execute([':id' => $id_depense]);
            $this->pdo->prepare('DELETE FROM depense WHERE id_depense = :id AND deleted_at IS NOT NULL')
                ->execute([':id' => $id_depense]);

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return true;
    }

    /**
     * Corbeille d'un utilisateur : dépenses supprimées, la plus récemment supprimée en premier.
     *
     * @return array<int, array{id_depense: int, id_user: int, user_nom: string, id_category: int, category: string, amount: float, label: string, date_depense: string, deleted_at: string}>
     */
    public function findDeletedByUser(int $id_user): array
    {
        $stmt = $this->pdo->prepare('SELECT d.id_depense, d.id_user, u.nom AS user_nom, d.id_category, c.name AS category, d.amount, d.label, d.date_depense, d.deleted_at
                                     FROM depense d
                                     JOIN categories c ON c.id_category = d.id_category
                                     JOIN users u ON u.id_user = d.id_user
                                     WHERE d.id_user = :id_user AND d.deleted_at IS NOT NULL
                                     ORDER BY d.deleted_at DESC, d.id_depense DESC');
        $stmt->execute([':id_user' => $id_user]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Corbeille de tous les utilisateurs (admin seulement), la plus récemment supprimée en premier.
     *
     * @return array<int, array{id_depense: int, id_user: int, user_nom: string, id_category: int, category: string, amount: float, label: string, date_depense: string, deleted_at: string}>
     */
    public function findAllDeleted(): array
    {
        $stmt = $this->pdo->prepare('SELECT d.id_depense, d.id_user, u.nom AS user_nom, d.id_category, c.name AS category, d.amount, d.label, d.date_depense, d.deleted_at
                                     FROM depense d
                                     JOIN categories c ON c.id_category = d.id_category
                                     JOIN users u ON u.id_user = d.id_user
                                     WHERE d.deleted_at IS NOT NULL
                                     ORDER BY d.deleted_at DESC, d.id_depense DESC');
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    /**
     * Une page des dépenses de l'utilisateur, triée et filtrée.
     *
     * @return array<int, array{id_depense: int, id_category: int, category: string, amount: float, label: string, date_depense: string}>
     */
    public function findPageByUser(int $id_user, DepenseFiltre $filtre, int $limit, int $offset): array
    {
        $column = self::SORTABLE[$filtre->sort] ?? 'd.date_depense';
        $dir = strtolower($filtre->order) === 'asc' ? 'ASC' : 'DESC';

        [$where, $params] = $this->filtres($filtre);

        $stmt = $this->pdo->prepare("SELECT d.id_depense, d.id_category, c.name AS category, d.amount, d.label, d.date_depense
                                 FROM depense d
                                 JOIN categories c ON c.id_category = d.id_category
                                 WHERE d.id_user = :id_user AND d.deleted_at IS NULL $where
                                 ORDER BY $column $dir, d.id_depense $dir
                                 LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':id_user', $id_user, PDO::PARAM_INT);
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array{nb: int, total: float}
     */
    public function statsByUser(int $id_user, DepenseFiltre $filtre): array
    {
        [$where, $params] = $this->filtres($filtre);

        $stmt = $this->pdo->prepare("SELECT COUNT(*) AS nb, COALESCE(SUM(d.amount), 0) AS total
                                 FROM depense d
                                 WHERE d.id_user = :id_user AND d.deleted_at IS NULL $where");
        $stmt->bindValue(':id_user', $id_user, PDO::PARAM_INT);
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return ['nb' => (int) $row['nb'], 'total' => (float) $row['total']];
    }

    /**
     * @return array{0: string, 1: array<string, int|string>}
     */

    private function filtres(DepenseFiltre $filtre): array
    {
        $where = '';
        $params = [];

        if ($filtre->recherche !== '') {
            $where .= ' AND d.label LIKE :q';
            $params[':q'] = '%' . $filtre->recherche . '%';
        }
        if ($filtre->id_category !== null) {
            $where .= ' AND d.id_category = :id_category';
            $params[':id_category'] = $filtre->id_category;
        }

        if ($filtre->date_debut !== '' && $filtre->date_fin !== '') {
            if ($this->util->deuxDateValides('depense', 'date_depense', 'date_depense', $filtre->date_debut, $filtre->date_fin)) {
                $where .= ' AND d.date_depense BETWEEN :date_debut AND :date_fin';
                $params[':date_debut'] = $filtre->date_debut;
                $params[':date_fin'] = $filtre->date_fin;
            }
        } elseif ($filtre->date_debut !== '') {
            $where .= ' AND d.date_depense >= :date_debut';
            $params[':date_debut'] = $filtre->date_debut;
        } elseif ($filtre->date_fin !== '') {
            $where .= ' AND d.date_depense <= :date_fin';
            $params[':date_fin'] = $filtre->date_fin;
        }

        return [$where, $params];
    }

    /**
     * Total de toutes les dépenses (tous les utilisateurs) entre $debut (inclus) et $fin (exclue).
     */
    public function findTotalPeriode(string $debut, string $fin): float
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(SUM(amount), 0) AS total FROM depense
             WHERE deleted_at IS NULL AND date_depense >= :debut AND date_depense < :fin'
        );
        $stmt->execute([':debut' => $debut, ':fin' => $fin]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? (float) $row['total'] : 0.0;
    }

    /**
     * Nombre de dépenses (tous les utilisateurs) entre $debut (inclus) et $fin (exclue).
     */
    public function findNbDepensePeriode(string $debut, string $fin): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) AS nb FROM depense
             WHERE deleted_at IS NULL AND date_depense >= :debut AND date_depense < :fin'
        );
        $stmt->execute([':debut' => $debut, ':fin' => $fin]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? (int) $row['nb'] : 0;
    }

    /**
     * Total par catégorie (tous les utilisateurs) entre $debut (inclus) et $fin (exclue), plus gros d'abord.
     *
     * @return list<array{categorie: string, total: float}>
     */
    public function findRepartitionParCategorie(string $debut, string $fin): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.name AS categorie, COALESCE(SUM(d.amount), 0) AS total
             FROM depense d
             JOIN categories c ON c.id_category = d.id_category
             WHERE d.deleted_at IS NULL
               AND d.date_depense >= :debut
               AND d.date_depense < :fin
             GROUP BY c.id_category, c.name
             ORDER BY total DESC'
        );
        $stmt->execute([':debut' => $debut, ':fin' => $fin]);
        $rows = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $rows[] = ['categorie' => (string) $r['categorie'], 'total' => (float) $r['total']];
        }
        return $rows;
    }

    /**
     * Total par jour ('2026-12-07') ou par mois ('2026-12') entre $debut (inclus) et $fin (exclue),
     * tous les utilisateurs. Les créneaux sans dépense sont absents (le contrôleur les complète).
     *
     * @param 'jour'|'mois' $granularite
     * @return array<string, float> clé du créneau => total
     */
    public function findTotauxParCreneau(string $debut, string $fin, string $granularite): array
    {
        // Longueur du préfixe de date : choisie dans une liste fermée, jamais venue de l'utilisateur
        $longueur = $granularite === 'mois' ? 7 : 10;
        $stmt = $this->pdo->prepare(
            "SELECT SUBSTR(date_depense, 1, $longueur) AS creneau, COALESCE(SUM(amount), 0) AS total
             FROM depense
             WHERE deleted_at IS NULL AND date_depense >= :debut AND date_depense < :fin
             GROUP BY creneau
             ORDER BY creneau"
        );
        $stmt->execute([':debut' => $debut, ':fin' => $fin]);
        $totaux = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $totaux[(string) $r['creneau']] = (float) $r['total'];
        }
        return $totaux;
    }

    /**
     * Les $limite utilisateurs qui ont le plus dépensé entre $debut (inclus) et $fin (exclue).
     *
     * @return list<array{nom: string, total: float, nb: int}>
     */
    public function findTopUtilisateurs(string $debut, string $fin, int $limite = 5): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.nom AS nom, COALESCE(SUM(d.amount), 0) AS total, COUNT(*) AS nb
             FROM depense d
             JOIN users u ON u.id_user = d.id_user
             WHERE d.deleted_at IS NULL
               AND d.date_depense >= :debut
               AND d.date_depense < :fin
             GROUP BY u.id_user, u.nom
             ORDER BY total DESC, u.nom
             LIMIT ' . max(1, $limite)
        );
        $stmt->execute([':debut' => $debut, ':fin' => $fin]);
        $rows = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $rows[] = ['nom' => (string) $r['nom'], 'total' => (float) $r['total'], 'nb' => (int) $r['nb']];
        }
        return $rows;
    }
}
