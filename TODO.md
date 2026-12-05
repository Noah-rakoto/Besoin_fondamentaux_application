# TODO — Suivi de dépenses
---

## Étape 0

- [ ] Passer `script/init.sql` + `script/data.sql` en migrations dans `migrations/` (`YYYYMMDDHHMMSS_*.sql`), vérifier `php runway migrate`
- [ ] Activer `PRAGMA foreign_keys = ON` à chaque connexion (`app/Utils/DatabaseFactory.php`) — sinon `RESTRICT` / `CASCADE` sont ignorés
- [ ] Ajouter au schéma (nouvelle migration) : `depense.deleted_at` (corbeille) et la table `depense_historique` (`id_depense`, `id_user`, `action`, `changes`, `created_at`)
- [ ] Figer `app/views/layout.twig` : menu, zone de messages flash, blocs `title` / `content`
- [ ] Fixer le contrat de session : `user = {id_user, nom, role}`
- [ ] Fixer la liste des routes (tableau ci-dessous)
- [ ] Créer les branches `feat/...` depuis `dev`

| Routes A | Routes B |
|---|---|
| `GET/POST /register`, `GET/POST /login`, `POST /logout` | `GET /expenses` (+ `?q=&category=&from=&to=&sort=&page=`) |
| `GET/POST /profile`, `POST /profile/password` | `GET /expenses/@id` |
| `GET /admin/categories`, `POST /admin/categories`, `POST /admin/categories/@id/delete` | `GET /expenses/new`, `POST /expenses`, `GET /expenses/@id/edit`, `POST /expenses/@id` |
| `GET /admin/users` | `POST /expenses/@id/delete`, `GET /trash`, `POST /trash/@id/restore`, `POST /trash/@id/purge` |
| Page 404 / erreur | `GET /dashboard?period=` |

---

## Utilisateurs et accès

### Retour utilisateur (à livrer en premier, B en dépend)
- [ ] Service de messages flash (succès / erreur) injecté par Dice, affiché dans le layout
- [ ] Messages qui ne disparaissent pas trop vite, pas seulement signalés par la couleur (icône / texte)
- [ ] Page d'erreur générique : jamais d'erreur technique affichée telle quelle

### Authentification (besoin 1)
- [ ] Modèle `User` (ActiveRecord, table `users`)
- [ ] Inscription : validation serveur, `password_hash()`, e-mail unique
- [ ] Connexion : `password_verify()`, `session_regenerate_id()`, message générique « identifiants invalides »
- [ ] Limite de tentatives de connexion
- [ ] Déconnexion en `POST`
- [ ] Remplacer `app/Model/AuthModel_sample.php` (pas de `$_SESSION` direct, pas de `Flight::`)

### Autorisation (besoin 2)
- [ ] `AuthMiddleware` : redirige vers `/login` si non connecté
- [ ] `AdminMiddleware` : 403 si `role != 'admin'`
- [ ] Le rôle vient de la base / session, jamais du client
- [ ] Jeton CSRF sur tous les formulaires `POST`
- [ ] Vérifier qu'aucune route n'est oubliée (API comprise)

### Navigation (besoin 3)
- [ ] Menu différent selon le rôle (visiteur / user / admin)
- [ ] Page d'accueil : redirige vers `/dashboard` si connecté, sinon `/login`
- [ ] Page 404
- [ ] Fil d'Ariane sur les pages profondes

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
- [ ] Création et modification (même vue Twig)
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

- [ ] Retirer le faux utilisateur de B
- [ ] Brancher les routes de B derrière `AuthMiddleware`
- [ ] Tests croisés : chacun teste les pages de l'autre (accès aux données d'autrui, CSRF, liste vide, 404)
- [ ] `composer check` passe (PHPUnit + PHPStan niveau 8)
- [ ] Fusion `dev` → `master`
