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

    /** Mois abrégés / complets pour les libellés des graphes (sans dépendre de l'extension intl). */
    private const MOIS_COURTS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    private const MOIS_LONGS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    public string $code;
    public string $debut;
    public string $fin;
    public string $libelle;
    public string $precDebut;
    public string $precFin;
    public string $precLibelle;
    /**
     * Découpage du graphe d'évolution : par jour (période d'un mois) ou par mois (année).
     *
     * @var 'jour'|'mois'
     */
    public string $granularite;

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
        $this->granularite = $pas === '1 year' ? 'mois' : 'jour';
    }

    /**
     * Tous les créneaux de la période, dans l'ordre, même ceux sans dépense.
     * cle : même format que Depense::findTotauxParCreneau ('2026-12-07' ou '2026-12').
     *
     * @return list<array{cle: string, court: string, libelle: string}>
     */
    public function creneaux(): array
    {
        $pas = $this->granularite === 'mois' ? '+1 month' : '+1 day';
        $fin = new DateTimeImmutable($this->fin);
        $creneaux = [];
        for ($d = new DateTimeImmutable($this->debut); $d < $fin; $d = $d->modify($pas)) {
            $mois = (int) $d->format('n') - 1;
            if ($this->granularite === 'mois') {
                $creneaux[] = [
                    'cle' => $d->format('Y-m'),
                    'court' => self::MOIS_COURTS[$mois],
                    'libelle' => self::MOIS_LONGS[$mois] . ' ' . $d->format('Y'),
                ];
            } else {
                $creneaux[] = [
                    'cle' => $d->format('Y-m-d'),
                    'court' => $d->format('j'),
                    'libelle' => $d->format('j') . ' ' . self::MOIS_LONGS[$mois] . ' ' . $d->format('Y'),
                ];
            }
        }
        return $creneaux;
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
