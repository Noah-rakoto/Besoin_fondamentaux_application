# TODO — Suivi de dépenses

---

## Étape 0

- [ ] Figer `app/views/partials/header.php` / `footer.php` : menu, zone de messages flash, variable `$title`
- [x] Fixer le contrat de session : `user = {id_user, nom, role}` → `$_SESSION['user']['id_user' | 'nom' | 'role']`
- [ ] Fixer la liste des routes (tableau ci-dessous)
- [x] Créer les branches `feat/...` depuis `dev`

| Routes A                                                                               | Routes B                                                                                      |
| -------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------- |
| `GET/POST /register`, `GET/POST /login`, `POST /logout`                                | `GET /expenses` (+ `?q=&category=&from=&to=&sort=&page=`)                                     |
| `GET/POST /profile`, `POST /profile/password`                                          | `GET /expenses/@id`                                                                           |
| `GET /admin/categories`, `POST /admin/categories`, `POST /admin/categories/@id/delete` | `GET /expenses/new`, `POST /expenses`, `GET /expenses/@id/edit`, `POST /expenses/@id`         |
| `GET /admin/users`                                                                     | `POST /expenses/@id/delete`, `GET /trash`, `POST /trash/@id/restore`, `POST /trash/@id/purge` |
| Page 404 / erreur                                                                      | `GET /dashboard?period=`                                                                      |

---

## Utilisateurs et accès

### Retour utilisateur (à livrer en prermier, B en dépend)

- [x] Service de messages flash (succès / erreur) , affiché dans le layout
- [x] Messages qui ne disparaissent pas trop vite, pas seulement signalés par la couleur (icône / texte)
- [x] Page d'erreur générique : jamais d'erreur technique affichée telle quelle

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
- [x] Limite de tentatives de connexion (5 échecs / 15 min par e-mail ou IP → 429)
- [x] Déconnexion en `POST` (vide la session + supprime le cookie)
- [x] Routes `GET/POST /login`, `POST /logout`, `GET/POST /register` dans `routes.php`
- [x] Contrôleurs : `SimplePdo` injecté par Dice (plus de `$this->app->db()`)

### Autorisation (besoin 2)

- [x] `AuthMiddleware` : redirige vers `/login` si non connecté
- [x] `AdminMiddleware` : 403 si `role != 'admin'`
- [x] Le rôle vient de la base / session, jamais du client
- [x] Groupes de routes protégés dans `routes.php` (vides pour l'instant) : `AuthMiddleware` et `/dashboard` + `AdminMiddleware`
- [x] Jeton CSRF sur tous les formulaires `POST`
- [x] Vérifier qu'aucune route n'est oubliée (API comprise)

### Navigation (besoin 3)

- [x] Menu différent selon le rôle (visiteur / user / admin)
- [x] Page d'accueil : redirige vers `/dashboard` si connecté, sinon `/login`
  - ⚠️ après connexion, un admin est envoyé vers `/dashboard` mais aucune route n'y répond encore (404)
- [x] Page 404
- [x] Fil d'Ariane sur les pages profondes

### Profil et paramètres (besoin 9)

- [x] Modifier son nom
- [x] Changer le mot de passe **en vérifiant l'ancien**
- [x] Changer l'e-mail en redemandant le mot de passe
- [x] Le rôle n'est **pas** modifiable depuis le profil

### Admin

- [x] CRUD des catégories
- [x] Suppression d'une catégorie utilisée : message clair (« X dépenses utilisent cette catégorie ») au lieu de l'erreur SQL `RESTRICT`
- [x] Liste des utilisateurs (lecture seule)

---

## Dépenses

### Liste (besoin 4)

- [x] Modèle `Depense` ( table `depense`), relation vers `categories`
- [x] Tableau : date, libellé, catégorie, montant
- [x] Pagination en SQL (`LIMIT` / `OFFSET`), jamais tout charger
- [x] Tri par colonne en SQL (pas seulement sur la page courante), colonnes autorisées en liste blanche
- [x] Recherche sur le libellé
- [x] Filtres : catégorie, période (du / au)
- [x] Filtres, tri et page gardés dans l'URL (conservés au retour)
- [x] État « liste vide » (tester avec Carol)
- [x] Total des dépenses affichées

### Détail (besoin 5)

- [x] Dépense + catégorie en **une** requête (jointure, pas de N+1)
- [x] 404 si l'id n'existe pas **ou** appartient à un autre utilisateur (tester Bob → dépense d'Alice)
- [x] Historique des modifications (`depense_historique`)
- [x] Boutons modifier / supprimer, lien retour vers la liste (avec ses filtres)

### Formulaire (besoin 6)

- [x] Création et modification (même vue PHP)
- [x] Champs typés : montant (`number`), date (`date`), catégorie (liste déroulante)
- [x] Validation **serveur** : montant ≥ 0, date valide, catégorie existante, libellé non vide
- [x] Messages d'erreur précis par champ
- [x] Saisie conservée après une erreur
- [x] Valeur par défaut : date du jour
- [x] Anti double envoi (redirection après `POST`, bouton désactivé)
- [x] Bouton Annuler
- [x] Écrire une ligne dans l'historique à chaque création / modification

### Suppression (besoin 7)

- [x] Confirmation avant suppression
- [x] Suppression logique (`deleted_at`), dépenses supprimées exclues de la liste et du tableau de bord
- [x] Corbeille : liste, restauration, suppression définitive
- [x] Vérifier le propriétaire avant toute suppression / restauration
- [x] Journaliser l'action dans l'historique

### Tableau de bord (besoin 8)

- [x] 3 indicateurs : total du mois, comparaison avec le mois précédent, nombre de dépenses
- [x] Graphique de répartition par catégorie
- [x] Choix de la période
- [x]findTotalPeriode Période affichée à côté des chiffres
- [x] Mêmes totaux que la liste avec le même filtre (réutiliser la même requête)
- [x] Raccourci « + Nouvelle dépense »
- [ ] (Bonus) alerte de dépassement de budget

---
### Mdp oublie (besoin 9)
- [x] mettre un link dans le login avec mdp oublie 
- [x] cree la toute avec /forgot dans le groupe login 
- [x] le rediriger vers un form pour au moins demander l'email
- [x] verification de l'email si elle existe puis pop up de changement de mdp 
- [x] donner le choix de skip ou de changer le mdp 
- [x] apres changement le rediriger vers la page de base par rapport au role 

## Étape 3 : Journal des actions sensibles (AuditLog)

- [x] Créer la migration SQL pour la table `audit_log` (id_log, user_id, action, target, ip_address, created_at) — fichiers `.sql` et `.mysql.sql`
- [x] Créer le modèle `App\Model\AuditLog` (PDO)
- [x] Enregistrer les connexions échouées dans AuditLog (AuthController::login)
- [x] Enregistrer les suppressions logiques et définitives dans AuditLog (CorbeilleController / DepenseController)
- [x] Enregistrer les changements de rôle dans AuditLog (AdminController — quand implémenté)
- [x] Créer la route `GET /admin/journal` protégée par AdminMiddleware
- [x] Créer `AdminController::journal()` avec pagination et filtres (action, utilisateur, date)
- [x] Créer la vue PHP `app/views/admin/journal.php` avec liste paginée et formulaire de filtre
- [x] Vérifier qu'aucune donnée sensible (mot de passe, jeton) n'est écrite dans AuditLog
- [x] Lancer `composer check` (PHPUnit + PHPStan niveau 8) et corriger les échecs

---
