<?php

namespace App\Controller;

use flight\Engine;
use flight\database\SimplePdo;
use App\Model\Depense;
use App\Model\DepenseFiltre;
use App\Model\Categories;
use App\Model\Util;
use App\Model\Action;
use App\Model\DepenseHistorique;
use App\Model\DhDetail;


class DepenseController
{
    protected Engine $app;
    protected SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(): void
    {
        $user = $_SESSION['user'];
        $model = new Depense($this->db);
        $parPage = 10;

        $categorieModel = new Categories($this->db);
        $categories = $categorieModel->findAll();

        $query = $this->app->request()->query;
        $sort = (string) ($query['sort'] ?? 'date');
        $sort = array_key_exists($sort, Depense::SORTABLE) ? $sort : 'date';
        $dir  = ($query['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $recherche = trim((string) ($query['recherche'] ?? ''));

        // ?categorie=3 → 3 seulement si la catégorie existe, sinon pas de filtre (null)
        $id_category = (int) ($query['categorie'] ?? 0);
        $idsValides = array_map('intval', array_column($categories, 'id_category'));
        $id_category = in_array($id_category, $idsValides, true) ? $id_category : null;

        // ?date_debut=2026-01-01 → gardé seulement si c'est une vraie date Y-m-d
        $date_debut = (string) ($query['date_debut'] ?? '');
        $date_debut = Util::estDate($date_debut) ? $date_debut : '';
        $date_fin = (string) ($query['date_fin'] ?? '');
        $date_fin = Util::estDate($date_fin) ? $date_fin : '';

        $filtre = new DepenseFiltre(
            $recherche,
            $id_category,
            $date_debut,
            $date_fin,
            $sort,
            $dir
        );

        $stats = $model->statsByUser((int) $user['id_user'], $filtre);
        $nbPages = max(1, (int) ceil($stats['nb'] / $parPage));

        $page = (int) ($query['page'] ?? 1);
        $page = min(max($page, 1), $nbPages);   // ?page=-3 → 1, ?page=999 → dernière page

        $depenses = $model->findPageByUser((int) $user['id_user'], $filtre, $parPage, ($page - 1) * $parPage);
        $this->app->render('depense', [
            'user' => $user,
            'depenses' => $depenses,
            'page' => $page,
            'nbPages' => $nbPages,
            'nbTotal' => (int) $stats['nb'],
            'total' => (float) $stats['total'],
            'role' => $user['role'],
            'sort' => $sort,
            'dir'  => $dir,
            'recherche' => $recherche,
            'categories' => $categories,
            'id_category' => $id_category,
            'date_debut' => $date_debut,
            'date_fin' => $date_fin,
        ]);
    }

    /**
     * Écrit une ligne dans l'historique d'une dépense (+ une ligne de détail par champ modifié).
     *
     * $avant / $apres : valeurs des champs suivis (DhDetail::CHAMPS : category, amount, label, date_depense).
     *  - creation     : $avant = [], $apres = nouvelles valeurs
     *  - modification : $avant = valeurs en base, $apres = valeurs envoyées
     *                   → aucune ligne écrite si rien n'a changé
     *  - suppression / restauration : $avant = $apres = [] (aucun détail)
     *
     * @param array<string, scalar|null> $avant
     * @param array<string, scalar|null> $apres
     */
    protected function enregistrerHistorique(int $id_depense, int $id_user, string $action, array $avant = [], array $apres = []): void
    {
        // Champs réellement modifiés : [champ => [ancienne, nouvelle]]
        $changements = [];
        foreach (DhDetail::CHAMPS as $champ) {
            if (!array_key_exists($champ, $avant) && !array_key_exists($champ, $apres)) {
                continue;
            }
            $ancienne = isset($avant[$champ]) ? (string) $avant[$champ] : null;
            $nouvelle = isset($apres[$champ]) ? (string) $apres[$champ] : null;
            if ($champ === 'amount' && $ancienne !== null && $nouvelle !== null && (float) $ancienne === (float) $nouvelle) {
                continue; // "120" et "120.0" : même montant
            }
            if ($ancienne !== $nouvelle) {
                $changements[$champ] = [$ancienne, $nouvelle];
            }
        }

        if ($action === Action::MODIFICATION && $changements === []) {
            return;
        }

        $id_action = (new Action($this->db))->findIdByNom($action);
        if ($id_action === null) {
            throw new \InvalidArgumentException("Action d'historique inconnue : $action");
        }

        $id_historique = (new DepenseHistorique($this->db))->create($id_depense, $id_user, $id_action);

        $detail = new DhDetail($this->db);
        foreach ($changements as $champ => [$ancienne, $nouvelle]) {
            $detail->create($id_historique, $champ, $ancienne, $nouvelle);
        }
    }
}
