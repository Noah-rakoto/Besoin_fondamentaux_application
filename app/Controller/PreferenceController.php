<?php

namespace App\Controller;

use App\Model\UserPreference;
use App\Utils\Flash;
use App\Utils\Traduction;
use flight\Engine;
use flight\database\SimplePdo;
use PDOException;

/**
 * Préférences de l'utilisateur connecté : langue et notifications.
 * Route protégée par AuthMiddleware, donc $_SESSION['user'] est défini ici.
 */
class PreferenceController
{
    protected Engine $app;
    protected SimplePdo $db;
    protected Flash $flash;
    protected Traduction $trad;

    public function __construct(Engine $app, SimplePdo $db, Flash $flash, Traduction $trad)
    {
        $this->app = $app;
        $this->db = $db;
        $this->flash = $flash;
        $this->trad = $trad;
    }

    /**
     * GET /preferences : formulaire avec les préférences actuelles.
     */
    public function index(): void
    {
        $id_user = (int) $_SESSION['user']['id_user'];
        $this->renderForm((new UserPreference($this->db))->findByUser($id_user), []);
    }

    /**
     * POST /preferences : vérifie la langue, enregistre et l'applique tout de suite.
     */
    public function enregistrer(): void
    {
        $id_user = (int) $_SESSION['user']['id_user'];
        $data = $this->app->request()->data;
        $preferences = [
            'langue' => trim((string) ($data->langue ?? '')),
            // Case non cochée : le navigateur n'envoie rien
            'notifications' => ($data->notifications ?? '') === '1',
        ];

        if (!Traduction::estLangue($preferences['langue'])) {
            $this->app->response()->status(422);
            $this->renderForm($preferences, ['langue' => $this->trad->t('preferences.langue_invalide')]);
            return;
        }

        try {
            (new UserPreference($this->db))->enregistrer($id_user, $preferences['langue'], $preferences['notifications']);
        } catch (PDOException $e) {
            $this->app->response()->status(500);
            $this->renderForm($preferences, ['global' => $this->trad->t('preferences.erreur')]);
            return;
        }

        $_SESSION['user']['langue'] = $preferences['langue'];

        // Message dans la nouvelle langue : $this->trad est encore dans l'ancienne
        $this->flash->success((new Traduction($preferences['langue']))->t('preferences.enregistrees'));
        $this->app->redirect('/preferences');
    }

    /**
     * @param array{langue: string, notifications: bool} $preferences
     * @param array<string, string> $errors
     */
    private function renderForm(array $preferences, array $errors): void
    {
        $user = $_SESSION['user'];
        $this->app->render('preferences', [
            'user' => $user,
            'role' => $user['role'],
            'preferences' => $preferences,
            'langues' => Traduction::LANGUES,
            'errors' => $errors,
        ]);
    }
}
