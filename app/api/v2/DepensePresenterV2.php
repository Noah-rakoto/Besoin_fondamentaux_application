<?php

namespace App\api\v2;

/**
 * Format de sortie d'une dépense pour l'API v2.
 *
 * Différences avec la v1 :
 *  - date_depense devient date ;
 *  - amount devient montant { valeur, devise }.
 */
class DepensePresenterV2
{
    /**
     * @param array<string, mixed> $depense  ligne renvoyée par le modèle Depense
     * @return array<string, mixed>
     */
    public static function presenter(array $depense): array
    {
        return [
            'id_depense' => (int) $depense['id_depense'],
            'id_category' => (int) $depense['id_category'],
            'category' => $depense['category'],
            'montant' => ['valeur' => (float) $depense['amount'], 'devise' => 'MGA'],
            'label' => $depense['label'],
            'date' => $depense['date_depense'],
        ];
    }
}
