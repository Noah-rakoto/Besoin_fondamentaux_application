<?php

namespace App\Model;

use PDO;

/**
 * Table `categories` (id_category, name, description, created_at, updated_at).
 */
class Categories
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<int, array{id_category: int, name: string, description: string|null}>
     */
    public function findAll(): array
    {
        $stmt = $this->pdo->prepare('SELECT id_category, name, description FROM categories ORDER BY name');
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array{id_category: int, name: string, description: string|null}|null
     */
    public function findById(int $id_category): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id_category, name, description FROM categories WHERE id_category = :id');
        $stmt->execute([':id' => $id_category]);
        $category = $stmt->fetch(PDO::FETCH_ASSOC);

        return $category === false ? null : $category;
    }

    /**
     * Is this name already used? (name is UNIQUE)
     * Pass $except_id when editing, so the category does not conflict with itself.
     */
    public function nameExists(string $name, ?int $except_id = null): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM categories WHERE name = :name AND id_category != :except');
        $stmt->execute([':name' => $name, ':except' => $except_id ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(string $name, ?string $description): void
    {
        $now  = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('INSERT INTO categories (name, description, created_at, updated_at)
                                     VALUES (:name, :description, :created_at, :updated_at)');
        $stmt->execute([
            ':name'        => $name,
            ':description' => $description,
            ':created_at'  => $now,
            ':updated_at'  => $now,
        ]);
    }

    public function update(int $id_category, string $name, ?string $description): void
    {
        $stmt = $this->pdo->prepare('UPDATE categories SET name = :name, description = :description, updated_at = :updated_at
                                     WHERE id_category = :id');
        $stmt->execute([
            ':name'        => $name,
            ':description' => $description,
            ':updated_at'  => date('Y-m-d H:i:s'),
            ':id'          => $id_category,
        ]);
    }

    /**
     * Number of expenses using this category.
     * Call it before delete(): the foreign key is ON DELETE RESTRICT,
     * so deleting a used category fails with an SQL error.
     */
    public function countDepenses(int $id_category): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM depense WHERE id_category = :id');
        $stmt->execute([':id' => $id_category]);
        return (int) $stmt->fetchColumn();
    }

    public function delete(int $id_category): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM categories WHERE id_category = :id');
        $stmt->execute([':id' => $id_category]);
    }
}
