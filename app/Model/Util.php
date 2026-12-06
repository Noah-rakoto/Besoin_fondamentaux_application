<?php

namespace App\Model;

use PDO;
use PDOException;

class Util
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @param mixed $date_debut
     * @param mixed $date_fin
     */
    public function deuxDateValides(string $tableName, string $date_debut_nom, string $date_fin_nom, $date_debut, $date_fin): bool
    {
        if (!is_string($date_debut) || !is_string($date_fin)
            || !self::estDate($date_debut) || !self::estDate($date_fin)) {
            return false;
        }

        if ($date_debut > $date_fin) {
            return false;
        }

        try {
            $this->pdo->query("SELECT $date_debut_nom, $date_fin_nom FROM $tableName LIMIT 0");
        } catch (PDOException $e) {
            return false;
        }

        return true;
    }

    /**
     * Vraie date au format Y-m-d (refuse 2026-02-30, 2026-1-5, etc.).
     */
    public static function estDate(string $date): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }

}
