<?php

namespace App\Controller;

use flight\Engine;
use flight\database\SimplePdo;
use App\Model\AuditLog;
use App\Model\Depense;
use App\Model\DepenseFiltre;
use App\Model\DepenseHistorique;
use App\Model\DhDetail;
use App\Model\Categories;
use App\Model\Util;
use App\Utils\Flash;


class DepenseController
{
    protected Engine $app;
    protected SimplePdo $db;
    protected Flash $flash;

    public function __construct(Engine $app, SimplePdo $db, Flash $flash)
    {
        $this->app = $app;
        $this->db = $db;
        $this->flash = $flash;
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
            'retour' => http_build_query(array_filter([
                'recherche'  => $recherche,
                'categorie'  => $id_category,
                'date_debut' => $date_debut,
                'date_fin'   => $date_fin,
                'sort'       => $sort,
                'dir'        => $dir,
                'page'       => $page,
            ], static fn($v) => $v !== null && $v !== '')),
        ]);
    }

    /**
     * GET /depense/add : formulaire vide (date du jour par défaut).
     */
    public function showAddDepense(): void
    {
        $retour = $this->nettoyerRetour((string) ($this->app->request()->query['retour'] ?? ''));
        $this->renderForm(null, ['date_depense' => date('Y-m-d')], [], null, $retour);
    }

    /**
     * POST /depense/add : valide, crée, écrit l'historique.
     */
    public function addDepense(): void
    {
        $id_user = (int) $_SESSION['user']['id_user'];

        $model = new Depense($this->db);
        $old = $this->lireSaisie();
        $retour = $this->nettoyerRetour((string) ($this->app->request()->data->retour ?? ''));

        $errors = $model->valider($old);
        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->renderForm(null, $old, $errors, null, $retour);
            return;
        }

        try {
            $model->creer($id_user, $old);
        } catch (\Throwable $e) {
            $this->app->response()->status(500);
            $this->renderForm(null, $old, ['global' => 'Une erreur est survenue, veuillez réessayer plus tard.'], null, $retour);
            return;
        }

        $this->flash->success('Dépense ajoutée.');
        $this->app->redirect($this->urlListe($retour));
    }

    /**
     * GET /depense/@id/edit : formulaire pré-rempli.
     * 404 si la dépense n'existe pas ou appartient à un autre utilisateur.
     */
    public function showEditDepense(string $id): void
    {
        $user = $_SESSION['user'];
        $depense = (new Depense($this->db))->findById((int) $id, (int) $user['id_user']);
        if ($depense === null) {
            $this->app->notFound();
            return;
        }

        $retour = $this->nettoyerRetour((string) ($this->app->request()->query['retour'] ?? ''));
        $this->renderForm($depense, $depense, [],null, $retour);
    }

    /**
     * POST /depense/@id/edit : valide, enregistre, écrit l'historique.
     */
    public function editDepense(string $id): void
    {
        $user = $_SESSION['user'];
        $id_user = (int) $user['id_user'];
        $model = new Depense($this->db);
        $retour = $this->nettoyerRetour((string) ($this->app->request()->data->retour ?? ''));

        // Vérifier le propriétaire AVANT toute écriture
        $depense = $model->findById((int) $id, $id_user);
        if ($depense === null) {
            $this->app->notFound();
            return;
        }

        $old = $this->lireSaisie();

        $errors = $model->valider($old);
        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->renderForm($depense, $old, $errors, null, $retour);
            return;
        }

        try {
            $model->modifier($depense, $id_user, $old);
        } catch (\Throwable $e) {
            $this->app->response()->status(500);
            $this->renderForm($depense, $old, ['global' => 'Une erreur est survenue, veuillez réessayer plus tard.'], null, $retour);
            return;
        }

        $this->flash->success('Dépense modifiée.');
        $this->app->redirect($this->urlListe($retour));
    }

    /**
     * POST /depense/@id/delete : met la dépense à la corbeille (deleted_at) et l'écrit dans l'historique.
     * 404 si la dépense n'existe pas, est déjà dans la corbeille ou appartient à un autre utilisateur.
     */
    public function deleteDepense(string $id): void
    {
        $id_user = (int) $_SESSION['user']['id_user'];
        $model = new Depense($this->db);
        $auditLog = new AuditLog($this->db);
        $retour = $this->nettoyerRetour((string) ($this->app->request()->data->retour ?? ''));
        $ip = (string) $this->app->request()->ip;

        try {
            $supprimee = $model->supprimer((int) $id, $id_user);
            
            if ($supprimee) {
                // Journal : suppression logique
                $auditLog->log($id_user, AuditLog::DELETE_SOFT, "depense:$id", $ip);
            }
        } catch (\PDOException $e) {
            $this->flash->error('Impossible de supprimer la dépense, veuillez réessayer plus tard.');
            $this->app->redirect($this->urlListe($retour));
            return;
        }

        if (!$supprimee) {
            $this->app->notFound();
            return;
        }

        $this->flash->success('Dépense déplacée dans la corbeille.');
        $this->app->redirect($this->urlListe($retour));
    }

    /**
     * Champs du formulaire envoyés en POST (trimés).
     *
     * @return array{id_category: string, amount: string, label: string, date_depense: string}
     */
    private function lireSaisie(): array
    {
        $data = $this->app->request()->data;

        return [
            'id_category'  => trim((string) ($data->id_category ?? '')),
            'amount'       => trim((string) ($data->amount ?? '')),
            'label'        => trim((string) ($data->label ?? '')),
            'date_depense' => trim((string) ($data->date_depense ?? '')),
        ];
    }

    /**
     * @param array<string, mixed>|null $depense  dépense en base (null = création)
     * @param array<string, mixed> $old      valeurs à afficher dans les champs
     * @param array<string, string> $errors
     * @param array<int, array<string, mixed>>|null $categories
     * @param string $retour
     */
    private function renderForm(?array $depense, array $old, array $errors, ?array $categories = null, string $retour = ''): void
    {
        $user = $_SESSION['user'];
        $this->app->render('depense_form', [
            'user' => $user,
            'role' => $user['role'],
            'depense' => $depense,
            'old' => $old,
            'errors' => $errors,
            'categories' => $categories ?? (new Categories($this->db))->findAll(),
            'retour' => $retour,

        ]);
    }

    private function nettoyerRetour(string $retour): string
    {
        parse_str(ltrim($retour, '?'), $params);
        $autorises = ['recherche', 'categorie', 'date_debut', 'date_fin', 'sort', 'dir', 'page'];
        $propre = [];
        foreach ($autorises as $cle) {
            if (isset($params[$cle]) && is_string($params[$cle]) && $params[$cle] !== '') {
                $propre[$cle] = $params[$cle];
            }
        }
        return http_build_query($propre);
    }

    private function urlListe(string $retour): string
    {
        return $retour === '' ? '/depense' : '/depense?' . $retour;
    }

    /**
     * GET /depense/@id/details : fiche de la dépense avec son historique.
     * 404 si la dépense n'existe pas ou appartient à un autre utilisateur.
     */
    public function getDepenseFiche(string $id): void
    {
        $user = $_SESSION['user'];
        $depense = (new Depense($this->db))->findById((int) $id, (int) $user['id_user']);
        if ($depense === null) {
            $this->app->notFound();
            return;
        }

        $historique = (new DepenseHistorique($this->db))->findByDepense((int) $id);
        $detailModel = new DhDetail($this->db);
        foreach ($historique as $i => $h) {
            $historique[$i]['details'] = $detailModel->findByHistorique((int) $h['id_historique']);
        }

        $this->app->render('details_depense', [
            'depense' => $depense,
            'historique' => $historique,
        ]);
    }
}
