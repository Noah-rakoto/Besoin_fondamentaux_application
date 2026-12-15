<?php

namespace App\api\v2;

use App\api\Reponse;
use App\Model\Depense;
use App\Model\DepenseFiltre;
use App\Model\User;
use flight\Engine;
use flight\database\SimplePdo;

/**
 * API v2 des dépenses.
 *
 * Même modèle que la v1 : seul le format change (enveloppe { data, meta },
 * présentateur v2, pagination, filtre ?categorie=, erreurs détaillées).
 * Comme en v1 : GET et DELETE pour l'utilisateur 2, POST et PUT avec l'id_user du corps.
 */
class DepenseControllerV2
{
    protected static int $idUser = 2;

    private const LIMITE_DEFAUT = 10;
    private const LIMITE_MAX = 100;

    /** Nom du champ dans le modèle → nom du champ en v2 (pour les erreurs de validation). */
    private const NOMS_V2 = [
        'amount' => 'montant',
        'date_depense' => 'date',
    ];

    protected Engine $app;
    protected SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    /**
     * GET /api/v2/depenses?page=1&limite=10&categorie=1
     */
    public function lister(): void
    {
        $query = $this->app->request()->query;

        $page = max(1, (int) ($query['page'] ?? 1));
        $limite = min(self::LIMITE_MAX, max(1, (int) ($query['limite'] ?? self::LIMITE_DEFAUT)));

        $categorie = $query['categorie'] ?? '';
        if ($categorie !== '' && !(is_string($categorie) && ctype_digit($categorie))) {
            Reponse::erreurV2($this->app, 'VALIDATION', 'Paramètre invalide', 400, [
                'categorie' => 'Identifiant de catégorie attendu.',
            ]);
            return;
        }
        $filtre = new DepenseFiltre('', $categorie === '' ? null : (int) $categorie);

        $depense = new Depense($this->db);
        $lignes = $depense->findPageByUser(self::$idUser, $filtre, $limite, ($page - 1) * $limite);
        $total = $depense->statsByUser(self::$idUser, $filtre)['nb'];

        Reponse::ok($this->app, [
            'data' => array_map([DepensePresenterV2::class, 'presenter'], $lignes),
            'meta' => ['page' => $page, 'limite' => $limite, 'total' => $total],
        ]);
    }

    public function lire(string $id): void
    {
        $depense = (new Depense($this->db))->findById((int) $id, self::$idUser);
        if ($depense === null) {
            $this->introuvable();
            return;
        }

        Reponse::ok($this->app, ['data' => DepensePresenterV2::presenter($depense)]);
    }

    public function creer(): void
    {
        $data = $this->corpsJson();
        if ($data === null) {
            return;
        }

        $id_user = $this->idUserDuCorps($data);
        if ($id_user === null) {
            return;
        }

        $depense = new Depense($this->db);
        $saisie = $this->saisie($data);
        if (!$this->saisieValide($depense, $saisie)) {
            return;
        }

        $id = $depense->creer($id_user, $saisie);

        $creee = $depense->findById($id, $id_user);
        if ($creee === null) {
            $this->erreurInterne();
            return;
        }

        $this->app->response()->header('Location', "/api/v2/depenses/$id");
        Reponse::ok($this->app, ['data' => DepensePresenterV2::presenter($creee)], 201);
    }

    public function modifier(string $id): void
    {
        $data = $this->corpsJson();
        if ($data === null) {
            return;
        }

        $id_user = $this->idUserDuCorps($data);
        if ($id_user === null) {
            return;
        }

        $depense = new Depense($this->db);
        $actuelle = $depense->findById((int) $id, $id_user);
        if ($actuelle === null) {
            $this->introuvable();
            return;
        }

        $saisie = $this->saisie($data);
        if (!$this->saisieValide($depense, $saisie)) {
            return;
        }

        $depense->modifier($actuelle, $id_user, $saisie);

        $modifiee = $depense->findById((int) $id, $id_user);
        if ($modifiee === null) {
            $this->erreurInterne();
            return;
        }

        Reponse::ok($this->app, ['data' => DepensePresenterV2::presenter($modifiee)]);
    }

    public function supprimer(string $id): void
    {
        if (!(new Depense($this->db))->supprimer((int) $id, self::$idUser)) {
            $this->introuvable();
            return;
        }

        $this->app->response()->status(204);
    }

    private function introuvable(): void
    {
        Reponse::erreurV2($this->app, 'NOT_FOUND', 'Dépense introuvable', 404);
    }

    private function erreurInterne(): void
    {
        Reponse::erreurV2($this->app, 'ERREUR_INTERNE', 'Erreur interne', 500);
    }

    /**
     * Corps JSON de la requête, ou null (réponse 400 déjà envoyée).
     *
     * @return array<mixed>|null
     */
    private function corpsJson(): ?array
    {
        $data = json_decode($this->app->request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreurV2($this->app, 'JSON_INVALIDE', 'Corps JSON invalide', 400);
            return null;
        }

        return $data;
    }

    /**
     * id_user du corps s'il existe, sinon null (réponse 400 déjà envoyée).
     *
     * @param array<mixed> $data
     */
    private function idUserDuCorps(array $data): ?int
    {
        $valeur = $data['id_user'] ?? 0;
        $id_user = is_numeric($valeur) ? (int) $valeur : 0;
        if ($id_user <= 0 || (new User($this->db))->findById($id_user) === null) {
            Reponse::erreurV2($this->app, 'VALIDATION', 'Données invalides', 400, [
                'id_user' => 'Utilisateur inexistant.',
            ]);
            return null;
        }

        return $id_user;
    }

    /**
     * Valide avec la règle commune Depense::valider() ; renvoie toutes les erreurs par champ.
     *
     * @param array{id_category: string, amount: string, label: string, date_depense: string} $saisie
     */
    private function saisieValide(Depense $depense, array $saisie): bool
    {
        $erreurs = $depense->valider($saisie);
        if ($erreurs === []) {
            return true;
        }

        $champs = [];
        foreach ($erreurs as $champ => $message) {
            $champs[self::NOMS_V2[$champ] ?? $champ] = $message;
        }

        Reponse::erreurV2($this->app, 'VALIDATION', 'Données invalides', 400, $champs);
        return false;
    }

    /**
     * Champs attendus par le modèle. En v2, le montant peut être envoyé
     * comme en v1 ("amount": 15000) ou au format v2 ("montant": {"valeur": 15000}),
     * et la date comme "date" ou "date_depense".
     *
     * @param array<mixed> $data
     * @return array{id_category: string, amount: string, label: string, date_depense: string}
     */
    private function saisie(array $data): array
    {
        $texte = function ($valeur): string {
            return is_scalar($valeur) ? trim((string) $valeur) : '';
        };

        $montant = $data['montant']['valeur'] ?? $data['amount'] ?? '';

        return [
            'id_category' => $texte($data['id_category'] ?? ''),
            'amount' => $texte($montant),
            'label' => $texte($data['label'] ?? ''),
            'date_depense' => $texte($data['date'] ?? $data['date_depense'] ?? ''),
        ];
    }
}
