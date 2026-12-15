<?php

namespace App\api\v1;

use App\Model\Depense;
use flight\Engine;
use flight\database\SimplePdo;
use App\api\Reponse;
use App\Model\User;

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

        $liste = (new Depense($this->db))->findAllByUser(self::$idUser);

        $this->app->json(array_map([DepensePresenterV1::class, 'presenter'], $liste));
    }

    public function lire(string $id): void
    {
        $depense = (new Depense($this->db))->findById((int) $id, self::$idUser);
        if ($depense === null) {
            Reponse::erreur($this->app, 'Dépense introuvable', 404);
            return;
        }

        $this->app->json(DepensePresenterV1::presenter($depense));
    }

    public function modifier(string $id): void
    {
        $depense = new Depense($this->db);

        $data = json_decode($this->app->request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur($this->app, 'Corps JSON invalide', 400);
            return;
        }

        $id_user = $this->idUserDuCorps($data);
        if ($id_user === null) {
            Reponse::erreur($this->app, 'id_user : utilisateur inexistant', 400);
            return;
        }

        $actuelle = $depense->findById((int) $id, $id_user);
        if ($actuelle === null) {
            Reponse::erreur($this->app, 'Dépense introuvable', 404);
            return;
        }

        $saisie = $this->saisie($data);
        $erreurs = $depense->valider($saisie);
        if ($erreurs !== []) {
            $champ = array_key_first($erreurs);
            Reponse::erreur($this->app, $champ . ' : ' . $erreurs[$champ], 400);
            return;
        }

        $depense->modifier($actuelle, $id_user, $saisie);

        $modifiee = $depense->findById((int) $id, $id_user);
        if ($modifiee === null) {
            Reponse::erreur($this->app, 'Erreur interne', 500);
            return;
        }

        Reponse::ok($this->app, DepensePresenterV1::presenter($modifiee));
    }

    public function supprimer(string $id): void
    {
        if (!(new Depense($this->db))->supprimer((int) $id, self::$idUser)) {
            Reponse::erreur($this->app, 'Dépense introuvable', 404);
            return;
        }

        $this->app->response()->status(204);
    }

    public function creer(): void
    {
        $data = json_decode($this->app->request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur($this->app, 'Corps JSON invalide', 400);
            return;
        }

        $id_user = $this->idUserDuCorps($data);
        if ($id_user === null) {
            Reponse::erreur($this->app, 'id_user : utilisateur inexistant', 400);
            return;
        }

        $depense = new Depense($this->db);
        $saisie = $this->saisie($data);

        $erreurs = $depense->valider($saisie);
        if ($erreurs !== []) {
            $champ = array_key_first($erreurs);
            Reponse::erreur($this->app, $champ . ' : ' . $erreurs[$champ], 400);
            return;
        }

        $id = $depense->creer($id_user, $saisie);

        $creee = $depense->findById($id, $id_user);
        if ($creee === null) {
            Reponse::erreur($this->app, 'Erreur interne', 500);
            return;
        }

        $this->app->response()->header('Location', "/api/v1/depenses/$id");
        Reponse::ok($this->app, DepensePresenterV1::presenter($creee), 201);
    }

    /**
     *
     * @param array<mixed> $data
     */
    private function idUserDuCorps(array $data): ?int
    {
        $valeur = $data['id_user'] ?? 0;
        $id_user = is_numeric($valeur) ? (int) $valeur : 0;
        if ($id_user <= 0 || (new User($this->db))->findById($id_user) === null) {
            return null;
        }

        return $id_user;
    }

    /**
     *
     * @param array<mixed> $data
     * @return array{id_category: string, amount: string, label: string, date_depense: string}
     */
    private function saisie(array $data): array
    {
        $champ = function (string $nom) use ($data): string {
            $valeur = $data[$nom] ?? '';
            return is_scalar($valeur) ? trim((string) $valeur) : '';
        };

        return [
            'id_category' => $champ('id_category'),
            'amount' => $champ('amount'),
            'label' => $champ('label'),
            'date_depense' => $champ('date_depense'),
        ];
    }
}
