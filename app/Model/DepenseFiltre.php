<?php

namespace App\Model;

/**
 * Critères de recherche / tri de la liste des dépenses (venant du formulaire GET).
 *
 * Chaîne vide ou null = pas de filtre sur ce champ.
 */
final class DepenseFiltre
{
    /** @var string */
    public $recherche;

    /** @var int|null */
    public $id_category;

    /** @var string */
    public $date_debut;

    /** @var string */
    public $date_fin;

    /** @var string */
    public $sort;

    /** @var string */
    public $order;

    public function __construct(
        string $recherche = '',
        ?int $id_category = null,
        string $date_debut = '',
        string $date_fin = '',
        string $sort = 'date',
        string $order = 'DESC'
    ) {
        $this->recherche = $recherche;
        $this->id_category = $id_category;
        $this->date_debut = $date_debut;
        $this->date_fin = $date_fin;
        $this->sort = $sort;
        $this->order = $order;
    }
}
