<?php

namespace App\Controller;

use App\Model\AuditLog;
use App\Model\User;
use App\Model\Util;
use flight\Engine;
use flight\database\SimplePdo;

/**
 * Contrôleur pour le journal des actions sensibles (audit log).
 * Réservé aux administrateurs.
 */
class AuditController
{
    protected Engine $app;
    protected SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    /**
     * GET /admin/journal : affiche le journal avec pagination et filtres.
     */
    public function index(): void
    {
        $auditModel = new AuditLog($this->db);
        $userModel = new User($this->db);

        $query = $this->app->request()->query;
        $parPage = 20;

        // Filtres
        $action_filter = trim((string) ($query['action'] ?? ''));
        $user_filter = (int) ($query['user'] ?? 0);
        $user_filter = $user_filter > 0 ? $user_filter : null;

        $date_debut = trim((string) ($query['date_debut'] ?? ''));
        $date_debut = Util::estDate($date_debut) ? $date_debut : null;

        $date_fin = trim((string) ($query['date_fin'] ?? ''));
        $date_fin = Util::estDate($date_fin) ? $date_fin : null;

        // Pagination
        $total = $auditModel->count($action_filter ?: null, $user_filter, $date_debut, $date_fin);
        $nbPages = max(1, (int) ceil($total / $parPage));

        $page = (int) ($query['page'] ?? 1);
        $page = min(max($page, 1), $nbPages);

        // Récupération des logs
        $logs = $auditModel->findPage(
            $parPage,
            ($page - 1) * $parPage,
            $action_filter ?: null,
            $user_filter,
            $date_debut,
            $date_fin
        );

        // Listes pour les filtres
        $actions = $auditModel->findDistinctActions();
        $users = $userModel->findAll();

        $this->app->render('admin/journal', [
            'user' => $_SESSION['user'],
            'role' => $_SESSION['user']['role'],
            'logs' => $logs,
            'page' => $page,
            'nbPages' => $nbPages,
            'total' => $total,
            'actions' => $actions,
            'users' => $users,
            'action_filter' => $action_filter,
            'user_filter' => $user_filter,
            'date_debut' => $date_debut ?? '',
            'date_fin' => $date_fin ?? '',
        ]);
    }
}
