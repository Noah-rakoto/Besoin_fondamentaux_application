<?php

namespace App\api\v1;

use App\Model\Depense;
use flight\Engine;
use flight\database\SimplePdo;
use App\api\Reponse;

class DepenseControllerV1
{
    protected static int $idUser = 2;
    protected Engine $app;
    protected SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    // public function lister(): void
    // {
    //     $id_user = $this->idUser();
    //     if ($id_user === null) {
    //         $this->app->json(['erreur' => 'Non authentifié'], 401);
    //         return;
    //     }

    //     $this->app->json((new Depense($this->db))->findAllByUser($id_user));
    // }


    // public function lire(string $id): void
    // {
    //     $id_user = $this->idUser();
    //     if ($id_user === null) {
    //         $this->app->json(['erreur' => 'Non authentifié'], 401);
    //         return;
    //     }

    //     $depense = (new Depense($this->db))->findById((int) $id, $id_user);
    //     if ($depense === null) {
    //         $this->app->json(['erreur' => 'Dépense introuvable'], 404);
    //         return;
    //     }

    //     $this->app->json($depense);
    // }

    /**
     * Id de l'utilisateur connecté, null s'il n'y a pas de session.
     */
    // private function idUser(): ?int
    // {
    //     $id_user = (int) ($_SESSION['user']['id_user'] ?? 0);

    //     return $id_user > 0 ? $id_user : null;
    // }

    public function lister(): void
    {
        
        $this->app->json((new Depense($this->db))->findAllByUser(self::$idUser));
    }

    public function lire(string $id): void
    {
        $depense = (new Depense($this->db))->findById((int) $id, self::$idUser);
        if ($depense === null) {
            Reponse::erreur($this->app, 'Dépense introuvable', 404);
            return;
        }

        $this->app->json($depense);
    }
}
