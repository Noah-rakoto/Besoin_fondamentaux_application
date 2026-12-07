<?php
namespace App\Controller;

use App\Model\Depense;
use App\Utils\Graphe;
use App\Utils\Periode;
use flight\Engine;
use flight\database\SimplePdo;

class DashboardController
{

    protected Engine $app;
    protected SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    /**
     * Données du tableau de bord pour une période (tous les utilisateurs).
     *
     * @return array{periode: Periode, total: float, totalPrecedent: float, nbdepense: int, repartition: list<array{categorie: string, total: float}>, evolution: list<array{cle: string, court: string, libelle: string, total: float}>, topUtilisateurs: list<array{nom: string, total: float, nb: int}>}
     */
    public function donnees(Periode $periode): array
    {
        $modele = new Depense($this->db);

        return [
            'periode' => $periode,
            'total' => $modele->findTotalPeriode($periode->debut, $periode->fin),
            'totalPrecedent' => $modele->findTotalPeriode($periode->precDebut, $periode->precFin),
            'nbdepense' => $modele->findNbDepensePeriode($periode->debut, $periode->fin),
            'repartition' => $modele->findRepartitionParCategorie($periode->debut, $periode->fin),
            'evolution' => Graphe::serie(
                $periode->creneaux(),
                $modele->findTotauxParCreneau($periode->debut, $periode->fin, $periode->granularite)
            ),
            'topUtilisateurs' => $modele->findTopUtilisateurs($periode->debut, $periode->fin, 5),
        ];
    }

    public function index(): void
    {
        $periode = Periode::depuis($this->app->request()->query['period']);

        $this->app->render('dashboard', array_merge($this->donnees($periode), [
            'user' => $_SESSION['user'],
            'role' => $_SESSION['user']['role'],
            'choixPeriode' => Periode::CHOIX,
        ]));
    }
}
