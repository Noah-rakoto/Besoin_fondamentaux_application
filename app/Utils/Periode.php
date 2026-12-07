<?php

namespace App\Utils;

use DateTimeImmutable;

/**
 * Période du tableau de bord (`?period=`), traduite en dates.
 *
 * Bornes : debut inclus, fin exclue (debut <= date_depense < fin).
 * La période "precedente" sert à la comparaison (même durée, juste avant).
 */
class Periode
{
    /** Valeurs acceptées pour ?period= (liste blanche) => libellé du choix. */
    public const CHOIX = [
        'mois' => 'Ce mois-ci',
        'mois_precedent' => 'Le mois dernier',
        'annee' => 'Cette année',
    ];

    public const DEFAUT = 'mois';

    public string $code;
    public string $debut;
    public string $fin;
    public string $libelle;
    public string $precDebut;
    public string $precFin;
    public string $precLibelle;

    private function __construct(string $code, DateTimeImmutable $debut, string $pas, string $format)
    {
        $prec = $debut->modify('-' . $pas);

        $this->code = $code;
        $this->debut = $debut->format('Y-m-d');
        $this->fin = $debut->modify('+' . $pas)->format('Y-m-d');
        $this->libelle = $debut->format($format);
        $this->precDebut = $prec->format('Y-m-d');
        $this->precFin = $this->debut;
        $this->precLibelle = $prec->format($format);
    }

    /**
     * @param mixed $code valeur brute de ?period= (non fiable)
     */
    public static function depuis($code, ?DateTimeImmutable $aujourdhui = null): self
    {
        $code = is_string($code) && isset(self::CHOIX[$code]) ? $code : self::DEFAUT;
        $jour = $aujourdhui ?? new DateTimeImmutable('today');
        $debutMois = $jour->modify('first day of this month');

        switch ($code) {
            case 'annee':
                return new self($code, $jour->setDate((int) $jour->format('Y'), 1, 1), '1 year', 'Y');
            case 'mois_precedent':
                return new self($code, $debutMois->modify('-1 month'), '1 month', 'm/Y');
            default:
                return new self($code, $debutMois, '1 month', 'm/Y');
        }
    }
}
