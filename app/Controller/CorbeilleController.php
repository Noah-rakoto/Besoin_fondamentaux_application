<?php

namespace App\Controller;

use App\Model\AuditLog;
use App\Model\Depense;
use App\Utils\Flash;
use flight\Engine;
use flight\database\SimplePdo;

/**
 * Corbeille : dépenses supprimées (deleted_at non NULL).
 * Un utilisateur voit et restaure seulement ses dépenses.
 * L'admin voit celles de tous et peut les supprimer définitivement (AdminMiddleware).
 */
class CorbeilleController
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

    /**
     * GET /corbeille : liste des dépenses supprimées (toutes pour l'admin, les siennes sinon).
     */
    public function index(): void
    {
        $user = $_SESSION['user'];
        $model = new Depense($this->db);
        $depenses = $user['role'] === 'admin'
            ? $model->findAllDeleted()
            : $model->findDeletedByUser((int) $user['id_user']);

        $this->app->render('corbeille', [
            'user' => $user,
            'role' => $user['role'],
            'depenses' => $depenses,
        ]);
    }

    /**
     * POST /corbeille/@id/restore : remet la dépense dans la liste et l'écrit dans l'historique.
     * 404 si la dépense n'est pas dans la corbeille de cet utilisateur.
     */
    public function restore(string $id): void
    {
        $id_user = (int) $_SESSION['user']['id_user'];
        $auditLog = new AuditLog($this->db);
        $ip = (string) $this->app->request()->ip;

        try {
            $ok = (new Depense($this->db))->restaurer((int) $id, $id_user);
            
            if ($ok) {
                // Journal : restauration
                $auditLog->log($id_user, AuditLog::RESTORE, "depense:$id", $ip);
            }
        } catch (\PDOException $e) {
            $this->flash->error('Impossible de restaurer la dépense, veuillez réessayer plus tard.');
            $this->app->redirect('/corbeille');
            return;
        }

        if (!$ok) {
            $this->app->notFound();
            return;
        }

        $this->flash->success('Dépense restaurée.');
        $this->app->redirect('/corbeille');
    }

    /**
     * POST /corbeille/@id/delete : suppression définitive (dépense + son historique), admin seulement.
     * 404 si la dépense n'est pas dans la corbeille.
     */
    public function destroy(string $id): void
    {
        $id_user = (int) $_SESSION['user']['id_user'];
        $auditLog = new AuditLog($this->db);
        $ip = (string) $this->app->request()->ip;

        try {
            $ok = (new Depense($this->db))->supprimerDefinitivement((int) $id);
            
            if ($ok) {
                // Journal : suppression définitive
                $auditLog->log($id_user, AuditLog::DELETE_HARD, "depense:$id", $ip);
            }
        } catch (\PDOException $e) {
            $this->flash->error('Impossible de supprimer définitivement la dépense, veuillez réessayer plus tard.');
            $this->app->redirect('/corbeille');
            return;
        }

        if (!$ok) {
            $this->app->notFound();
            return;
        }

        $this->flash->success('Dépense supprimée définitivement.');
        $this->app->redirect('/corbeille');
    }
}
