<?php

namespace App\Utils;

/**
 * Calculs des graphes du tableau de bord (rendus en HTML/CSS dans les vues).
 * Aucune dépendance : échelle « ronde », formats français, séries complétées.
 */
class Graphe
{
    /**
     * Échelle d'un axe de 0 à un maximum « rond », avec $nbIntervalles graduations régulières.
     * Ex. max 83 500 → [0, 25 000, 50 000, 75 000, 100 000].
     *
     * @return array{max: float, graduations: list<float>}
     */
    public static function echelle(float $valeurMax, int $nbIntervalles = 4): array
    {
        if ($valeurMax <= 0) {
            return ['max' => 1.0, 'graduations' => [0.0]];
        }

        $brut = $valeurMax / $nbIntervalles;
        $puissance = 10 ** floor(log10($brut));
        $pas = $puissance * 10;
        foreach ([1, 2, 2.5, 5, 10] as $multiple) {
            if ($multiple * $puissance >= $brut) {
                $pas = $multiple * $puissance;
                break;
            }
        }

        $nb = (int) ceil($valeurMax / $pas);
        $graduations = [];
        for ($i = 0; $i <= $nb; $i++) {
            $graduations[] = $i * $pas;
        }
        return ['max' => $nb * $pas, 'graduations' => $graduations];
    }

    /**
     * Montant complet, à la française : 1 234 567,50
     */
    public static function montant(float $valeur): string
    {
        return number_format($valeur, 2, ',', ' ');
    }

    /**
     * Montant compact pour un axe ou un libellé court : 950 · 12 k · 1,2 M
     */
    public static function compact(float $valeur): string
    {
        $abs = abs($valeur);
        if ($abs >= 1_000_000) {
            return self::sansZeroInutile($valeur / 1_000_000) . ' M';
        }
        if ($abs >= 10_000) {
            return self::sansZeroInutile($valeur / 1_000) . ' k';
        }
        return number_format($valeur, 0, ',', ' ');
    }

    /**
     * Pourcentage de $valeur dans $total, borné à [0, 100].
     */
    public static function pourcentage(float $valeur, float $total): float
    {
        if ($total <= 0) {
            return 0.0;
        }
        return max(0.0, min(100.0, $valeur / $total * 100));
    }

    /**
     * Associe un total à chaque créneau, 0 quand il n'y a rien eu ce jour / ce mois.
     *
     * @param list<array{cle: string, court: string, libelle: string}> $creneaux
     * @param array<string, float> $totaux clé du créneau => total
     * @return list<array{cle: string, court: string, libelle: string, total: float}>
     */
    public static function serie(array $creneaux, array $totaux): array
    {
        $serie = [];
        foreach ($creneaux as $c) {
            $serie[] = $c + ['total' => $totaux[$c['cle']] ?? 0.0];
        }
        return $serie;
    }

    private static function sansZeroInutile(float $valeur): string
    {
        $arrondi = round($valeur, 1);
        return number_format($arrondi, $arrondi == floor($arrondi) ? 0 : 1, ',', ' ');
    }
}
