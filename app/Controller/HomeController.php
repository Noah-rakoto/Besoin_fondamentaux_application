<?php
namespace App\Controller;

use flight\Engine;

/**
 * Point d'entrée "/" : pas de page propre, redirige selon le rôle.
 * Admin → /dashboard, utilisateur → /depense.
 * Route protégée par AuthMiddleware, donc $_SESSION['user'] est défini ici.
 */
class HomeController
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function index(): void
    {
        if (($_SESSION['user']['role'] ?? null) === 'admin') {
            $this->app->redirect('/dashboard');
        } else {
            $this->app->redirect('/depense');
        }
    }
}
