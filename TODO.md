# TODO — Suivi de dépenses
---

## Étape 0
- [ ] Figer `app/views/partials/header.php` / `footer.php` : menu, zone de messages flash, variable `$title`
- [x] Fixer le contrat de session : `user = {id_user, nom, role}` → `$_SESSION['user']['id_user' | 'nom' | 'role']`
- [ ] Fixer la liste des routes (tableau ci-dessous)
- [x] Créer les branches `feat/...` depuis `dev`

| Routes A | Routes B |
|---|---|
| `GET/POST /register`, `GET/POST /login`, `POST /logout` | `GET /expenses` (+ `?q=&category=&from=&to=&sort=&page=`) |
| `GET/POST /profile`, `POST /profile/password` | `GET /expenses/@id` |
| `GET /admin/categories`, `POST /admin/categories`, `POST /admin/categories/@id/delete` | `GET /expenses/new`, `POST /expenses`, `GET /expenses/@id/edit`, `POST /expenses/@id` |
| `GET /admin/users` | `POST /expenses/@id/delete`, `GET /trash`, `POST /trash/@id/restore`, `POST /trash/@id/purge` |
| Page 404 / erreur | `GET /dashboard?period=` |

---

## Utilisateurs et accès

### Retour utilisateur (à livrer en prermier, B en dépend)
- [ ] Service de messages flash (succès / erreur) injecté par Dice, affiché dans le layout
- [ ] Messages qui ne disparaissent pas trop vite, pas seulement signalés par la couleur (icône / texte)
- [ ] Page d'erreur générique : jamais d'erreur technique affichée telle quelle

### Authentification (besoin 1)
- [x] AuthMiddleware
- [x] Modèle `User` (table `users`)
- [x] Inscription : validation serveur, `password_hash()`, e-mail unique
  - [x] register(string $email, string $password, string $nom) dans User (`password_hash()`)
  - [x] register() dans RegisterController (champs vides, e-mail déjà pris, erreurs SQL via `PDOException`)
  - [x] Validation serveur complète (format e-mail, longueur du mot de passe, confirmation)
- [x] Connexion : `password_verify()`, `session_regenerate_id()`, message générique « identifiants invalides »
  - [x] authenticate (string email, string password) dans User (`password_verify()`)
  - [x] login() in AuthController (`session_regenerate_id(true)`, erreurs SQL via `PDOException`)
  - [x] Afficher le message générique dans la vue (`?error=1` identifiants, `?error=2` erreur serveur)
- [x] Vues `login.php` et `register.php` (erreurs par champ, saisie conservée, message après inscription)
- [ ] Limite de tentatives de connexion
- [x] Déconnexion en `POST` (vide la session + supprime le cookie)
- [x] Routes `GET/POST /login`, `POST /logout`, `GET/POST /register` dans `routes.php`
- [x] Contrôleurs : `SimplePdo` injecté par Dice (plus de `$this->app->db()`)

### Autorisation (besoin 2)
- [x] `AuthMiddleware` : redirige vers `/login` si non connecté
- [ ] `AdminMiddleware` : 403 si `role != 'admin'`
  - ⚠️ existe, mais redirige vers `/` au lieu de répondre 403
- [x] Le rôle vient de la base / session, jamais du client
- [x] Groupes de routes protégés dans `routes.php` (vides pour l'instant) : `AuthMiddleware` et `/dashboard` + `AdminMiddleware`
- [ ] Jeton CSRF sur tous les formulaires `POST`
- [ ] Vérifier qu'aucune route n'est oubliée (API comprise)

### Navigation (besoin 3)
- [x] Menu différent selon le rôle (visiteur / user / admin)
- [x] Page d'accueil : redirige vers `/dashboard` si connecté, sinon `/login`
  - ⚠️ après connexion, un admin est envoyé vers `/dashboard` mais aucune route n'y répond encore (404)
- [x] Page 404
- [x] Fil d'Ariane sur les pages profondes

### Profil et paramètres (besoin 9)
- [ ] Modifier son nom
- [ ] Changer le mot de passe **en vérifiant l'ancien**
- [ ] Changer l'e-mail en redemandant le mot de passe
- [ ] Le rôle n'est **pas** modifiable depuis le profil
- [ ] (Bonus) budget mensuel, langue

### Admin
- [ ] CRUD des catégories
- [ ] Suppression d'une catégorie utilisée : message clair (« X dépenses utilisent cette catégorie ») au lieu de l'erreur SQL `RESTRICT`
- [ ] Liste des utilisateurs (lecture seule)

---

## Dépenses

### Liste (besoin 4)
- [ ] Modèle `Depense` (ActiveRecord, table `depense`), relation vers `categories`
- [ ] Tableau : date, libellé, catégorie, montant
- [ ] Pagination en SQL (`LIMIT` / `OFFSET`), jamais tout charger
- [ ] Tri par colonne en SQL (pas seulement sur la page courante), colonnes autorisées en liste blanche
- [ ] Recherche sur le libellé
- [ ] Filtres : catégorie, période (du / au)
- [ ] Filtres, tri et page gardés dans l'URL (conservés au retour)
- [ ] État « liste vide » (tester avec Carol)
- [ ] Total des dépenses affichées

### Détail (besoin 5)
- [ ] Dépense + catégorie en **une** requête (jointure, pas de N+1)
- [ ] 404 si l'id n'existe pas **ou** appartient à un autre utilisateur (tester Bob → dépense d'Alice)
- [ ] Historique des modifications (`depense_historique`)
- [ ] Boutons modifier / supprimer, lien retour vers la liste (avec ses filtres)

### Formulaire (besoin 6)
- [ ] Création et modification (même vue PHP)
- [ ] Champs typés : montant (`number`), date (`date`), catégorie (liste déroulante)
- [ ] Validation **serveur** : montant ≥ 0, date valide, catégorie existante, libellé non vide
- [ ] Messages d'erreur précis par champ
- [ ] Saisie conservée après une erreur
- [ ] Valeur par défaut : date du jour
- [ ] Anti double envoi (redirection après `POST`, bouton désactivé)
- [ ] Bouton Annuler
- [ ] Écrire une ligne dans l'historique à chaque création / modification

### Suppression (besoin 7)
- [ ] Confirmation avant suppression
- [ ] Suppression logique (`deleted_at`), dépenses supprimées exclues de la liste et du tableau de bord
- [ ] Corbeille : liste, restauration, suppression définitive
- [ ] Vérifier le propriétaire avant toute suppression / restauration
- [ ] Journaliser l'action dans l'historique

### Tableau de bord (besoin 8)
- [ ] 3 indicateurs : total du mois, comparaison avec le mois précédent, nombre de dépenses
- [ ] Graphique de répartition par catégorie
- [ ] Choix de la période
- [ ] Période affichée à côté des chiffres
- [ ] Mêmes totaux que la liste avec le même filtre (réutiliser la même requête)
- [ ] Raccourci « + Nouvelle dépense »
- [ ] (Bonus) alerte de dépassement de budget

---

- [ ] Créer `app/config/config.php` (depuis `config_sample.php`) et/ou `.env` : la base est maintenant **obligatoire**, l'appli ne démarre pas sans
- [ ] Retirer le faux utilisateur de B
- [ ] Brancher les routes de B derrière `AuthMiddleware`
- [ ] Tests croisés : chacun teste les pages de l'autre (accès aux données d'autrui, CSRF, liste vide, 404)
- [ ] `composer check` passe (PHPUnit + PHPStan niveau 8)
- [ ] Fusion `dev` → `master`
