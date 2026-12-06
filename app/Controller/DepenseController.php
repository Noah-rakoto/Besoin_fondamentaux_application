<?php

namespace App\Controller;

use flight\Engine;
use flight\database\SimplePdo;
use App\Model\Depense;
use App\Model\Categories;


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

        $stats = $model->statsByUser((int) $user['id_user'], $recherche, $id_category);
        $nbPages = max(1, (int) ceil($stats['nb'] / $parPage));

        $page = (int) ($query['page'] ?? 1);
        $page = min(max($page, 1), $nbPages);   // ?page=-3 → 1, ?page=999 → dernière page

        $depenses = $model->findPageByUser((int) $user['id_user'], $parPage, ($page - 1) * $parPage, $sort, $dir, $recherche, $id_category);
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
        ]);
    }
}
