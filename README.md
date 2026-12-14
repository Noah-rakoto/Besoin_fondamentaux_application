# Suivi de dépenses — FlightPHP

Application web de gestion des dépenses personnelles, construite avec [Flight PHP](https://docs.flightphp.com) et SQLite.

Fonctionnalités principales :

- inscription, connexion et déconnexion (limite de tentatives, CSRF sur tous les formulaires)
- gestion de ses dépenses : ajout, modification, suppression vers une **corbeille** (restauration ou suppression définitive)
- historique des modifications de chaque dépense
- perte de connexion : saisie conservée, bouton « Réessayer » et aucun doublon
- profil utilisateur (modification, changement de mot de passe)
- préférences : langue de l'interface et notifications par e-mail
- espace **admin** : tableau de bord, liste des utilisateurs, gestion des catégories

---

## 1. Prérequis

| Outil | Version | Vérifier |
|-------|---------|----------|
| PHP | 8.2 ou plus | `php -v` |
| Extensions PHP | `pdo`, `pdo_sqlite`, `json` | `php -m \| grep -i -E "pdo\|sqlite\|json"` |
| Composer | 2.x | `composer -V` |
| SQLite (CLI) | 3.x | `sqlite3 --version` |

Sous Ubuntu / Debian :

```bash
sudo apt install php php-sqlite3 composer sqlite3
```

---

## 2. Installation

```bash
# 1. Récupérer le projet
git clone <url-du-depot>
cd Besoin_fondamentaux_application

# 2. Installer les dépendances PHP
composer install

# 3. Créer les fichiers de configuration locaux (ignorés par git)
cp app/config/config_sample.php app/config/config.php
cp .env.example .env
```

Les valeurs par défaut suffisent pour travailler en local (SQLite, mode debug).

---

## 3. Base de données

La base est un fichier SQLite : `database.sqlite` à la racine du projet.
Les scripts sont dans [script/](script/) :

| Fichier | Rôle |
|---------|------|
| [script/schema.sql](script/schema.sql) | Crée toutes les tables (users, categories, depense, historique, …) |
| [script/seed.sql](script/seed.sql) | Insère des données de test (comptes, catégories, ~200 dépenses) |

Créer une base neuve :

```bash
rm -f database.sqlite
sqlite3 database.sqlite < script/schema.sql
sqlite3 database.sqlite < script/seed.sql
```

> ⚠️ `schema.sql` utilise `CREATE TABLE` : il échoue si les tables existent déjà. Supprimez `database.sqlite` avant de le relancer.

Base déjà existante : lancer une seule fois les migrations qui manquent, sans perdre ses données :

```bash
sqlite3 database.sqlite < script/migration_user_preference.sql   # table des préférences
sqlite3 database.sqlite < script/migration_cle_envoi.sql         # pas de doublon quand on réessaie un envoi
```

Le schéma de la base (diagramme) est décrit dans [doc/modele/schema.md](doc/modele/schema.md).

### Comptes de test

Créés par `seed.sql` :

| E-mail | Mot de passe | Rôle | Utilité |
|--------|--------------|------|---------|
| `admin@depense.test` | `admin123` | admin | tableau de bord, utilisateurs, catégories |
| `alice@depense.test` | `user123` | user | beaucoup de dépenses (pagination) |
| `bob@depense.test` | `user123` | user | peu de dépenses |
| `carol@depense.test` | `user123` | user | aucune dépense (liste vide) |

---

## 4. Lancer l'application

```bash
composer start
```

Puis ouvrir **http://localhost:8000** : vous êtes redirigé vers la page de connexion.

Avec Docker (optionnel) :

```bash
docker compose up
# → http://localhost:8080
```

### Pages principales

| URL | Accès | Description |
|-----|-------|-------------|
| `/login`, `/register` | public | connexion / inscription |
| `/` | connecté | accueil |
| `/depense` | connecté | liste des dépenses, `/depense/add` pour ajouter |
| `/corbeille` | connecté | dépenses supprimées (restaurer / supprimer définitivement) |
| `/profile` | connecté | profil, modification, mot de passe |
| `/preferences` | connecté | langue (français, anglais) et notifications |
| `/dashboard` | admin | tableau de bord |
| `/admin/users` | admin | liste des utilisateurs |
| `/admin/categories` | admin | gestion des catégories |

Toutes les routes sont déclarées dans [app/config/routes.php](app/config/routes.php).

---

## 5. Configuration

Deux fichiers, tous deux **ignorés par git** :

- [app/config/config.php](app/config/config_sample.php) — valeurs par défaut du projet
- `.env` — valeurs propres à votre machine ; elles **remplacent** celles de `config.php`

Variables utiles dans `.env` :

| Variable | Exemple | Effet |
|----------|---------|-------|
| `APP_DEBUG` | `true` | `true` : erreurs détaillées (Tracy) ; `false` : page d'erreur générique |
| `APP_TIMEZONE` | `Indian/Antananarivo` | fuseau horaire |
| `DB_SQLITE_PATH` | `/chemin/vers/database.sqlite` | utiliser un autre fichier de base |

Ne mettez jamais de mot de passe ou de secret dans un fichier versionné (voir [SECURITY.md](SECURITY.md)).

---

## 6. Tests et analyse statique

```bash
composer test      # tests PHPUnit
composer analyse   # PHPStan niveau 8
composer check     # les deux
```

À lancer avant chaque commit qui touche au code PHP.

---

## 7. Structure du projet

```
app/
  config/       bootstrap, services (DI), routes, config
  Controller/   contrôleurs (Auth, Depense, Corbeille, Admin, Dashboard, Profile, …)
  Middleware/   AuthMiddleware, AdminMiddleware, CsrfMiddleware, en-têtes de sécurité
  Model/        modèles ActiveRecord (User, Depense, Categories, historique, …)
  views/        vues PHP (+ partials : header, sidebar, footer, csrf)
  log/          logs d'erreurs (Tracy)
public/         point d'entrée web (index.php) et fichiers statiques
script/         scripts SQL (schéma + données de test)
tests/          tests PHPUnit
doc/            documentation (schéma de la base, conventions de commit)
```

---

## 8. Problèmes fréquents

| Symptôme | Solution |
|----------|----------|
| `could not find driver` | installer l'extension `pdo_sqlite` (`sudo apt install php-sqlite3`) |
| `no such table: users` | la base est vide : relancer les commandes de la [section 3](#3-base-de-données) |
| `table users already exists` | supprimer `database.sqlite` avant de relancer `schema.sql` |
| `config.php` introuvable / erreur au démarrage | `cp app/config/config_sample.php app/config/config.php` |
| `Class ... not found` | `composer install` (ou `composer dump-autoload`) |
| `Address already in use` sur le port 8000 | `php -S localhost:8001 -t public` |
| Page blanche ou erreur 500 | passer `APP_DEBUG=true` dans `.env` et consulter `app/log/` |

---

## 9. Contribuer

- Travailler sur une branche `feat/...` créée depuis `dev`, puis ouvrir une PR vers `dev`.
- Messages de commit : voir [doc/guide_des_conventional_commits.md](doc/guide_des_conventional_commits.md).
- Tâches en cours : [TODO.md](TODO.md).
- Conventions de code (contrôleurs, modèles, vues…) : [AGENTS.md](AGENTS.md) et les `AGENTS.md` de chaque dossier.
- Documentation d'origine du squelette Flight : [doc/flight-skeleton.md](doc/flight-skeleton.md).
