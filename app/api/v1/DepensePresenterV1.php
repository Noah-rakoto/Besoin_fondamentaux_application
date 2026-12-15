<?php

namespace App\api\v1;

/**
 * Format de sortie d'une dépense pour l'API v1.
 */
class DepensePresenterV1
{
    /**
     * La v1 renvoie les champs tels que le modèle les fournit.
     *
     * @param array<string, mixed> $depense  ligne renvoyée par le modèle Depense
     * @return array<string, mixed>
     */
    public static function presenter(array $depense): array
    {
        return $depense;
    }
}
