<?php

namespace App\Controller;

use flight\Engine;
use flight\database\SimplePdo;
use App\Model\Depense;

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

        $stats = $model->statsByUser((int) $user['id_user']);
        $nbPages = max(1, (int) ceil($stats['nb'] / $parPage));

        $page = (int) ($this->app->request()->query['page'] ?? 1);
        $page = min(max($page, 1), $nbPages);   // ?page=-3 → 1, ?page=999 → dernière page

        $query = $this->app->request()->query;
        $sort = (string) ($query['sort'] ?? 'date');
        $sort  = array_key_exists($sort, Depense::SORTABLE) ? $sort : 'date';
        $dir   = ($query['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $recherche = $query['recherche'] ?? '';

        $depenses = $model->findPageByUser((int) $user['id_user'], $parPage, ($page - 1) * $parPage, $sort, $dir, $recherche);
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
            'recherche' => $recherche
        ]);
    }
}
