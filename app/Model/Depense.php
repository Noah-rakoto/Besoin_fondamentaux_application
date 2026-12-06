<?php

namespace App\Model;

use PDO;

/**
 * Table `depense` (id_depense, id_user, id_category, amount, label, date_depense, created_at, updated_at).
 *
 * Every method takes $id_user: a user can only see / change / delete their own expenses.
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
        'date'     => 'd.date_depense',
        'label'    => 'd.label',
        'category' => 'c.name',
        'amount'   => 'd.amount',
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
                                     WHERE d.id_user = :id_user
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
                                     WHERE d.id_depense = :id AND d.id_user = :id_user');
        $stmt->execute([':id' => $id_depense, ':id_user' => $id_user]);
        $depense = $stmt->fetch(PDO::FETCH_ASSOC);

        return $depense === false ? null : $depense;
    }

    /**
     * @return int id_depense créé
     */
    public function create(int $id_user, int $id_category, float $amount, string $label, string $date_depense): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('INSERT INTO depense (id_user, id_category, amount, label, date_depense, created_at, updated_at)
                                     VALUES (:id_user, :id_category, :amount, :label, :date_depense, :created_at, :updated_at)');
        $stmt->execute([
            ':id_user' => $id_user,
            ':id_category' => $id_category,
            ':amount' => $amount,
            ':label' => $label,
            ':date_depense' => $date_depense,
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

    public function delete(int $id_depense, int $id_user): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM depense WHERE id_depense = :id AND id_user = :id_user');
        $stmt->execute([':id' => $id_depense, ':id_user' => $id_user]);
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
                                 WHERE d.id_user = :id_user $where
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
                                 WHERE d.id_user = :id_user $where");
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
}
