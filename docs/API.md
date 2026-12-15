# API REST des dépenses

L'API expose en JSON les dépenses de l'application de suivi de dépenses. Deux versions coexistent :

| Version | Adresse | État |
|---------|---------|------|
| v1 | `/api/v1` | dépréciée, retirée le 30/06/2027 |
| v2 | `/api/v2` | stable, à utiliser |

Toutes les réponses sont en `Content-Type: application/json`. Les requêtes `POST` et `PUT` envoient un corps JSON avec l'en-tête `Content-Type: application/json`.

Dans les exemples, le serveur tourne sur `http://localhost:8000` (`php -S localhost:8000 -t public`). Dans les vraies réponses, les accents sont échappés (`"Dépense"`) ; ils sont écrits en clair ici pour la lecture.

## Données utiles

**Utilisateur.** La lecture (`GET`) et la suppression (`DELETE`) portent sur les dépenses de l'utilisateur n° 2. La création (`POST`) et la modification (`PUT`) prennent l'utilisateur dans le champ `id_user` du corps, qui doit exister.

**Catégories** (`id_category`) :

| id | nom | id | nom |
|----|-----|----|-----|
| 1 | Alimentation | 5 | Loisirs |
| 2 | Transport | 6 | Études |
| 3 | Logement | 7 | Communication |
| 4 | Santé | 8 | Divers |

**Règles de validation** (identiques en v1, en v2 et dans le formulaire web) :

| Champ | Règle |
|-------|-------|
| `label` | obligatoire, 255 caractères au plus |
| montant (`amount` en v1, `montant.valeur` en v2) | nombre positif ou nul |
| date (`date_depense` en v1, `date` en v2) | date valide au format `AAAA-MM-JJ` |
| `id_category` | catégorie existante |

**Codes HTTP**

| Code | Signification |
|------|---------------|
| 200 | lecture ou modification réussie |
| 201 | création réussie (en-tête `Location` = adresse de la nouvelle dépense) |
| 204 | suppression réussie (pas de corps) |
| 400 | corps JSON invalide, données invalides ou paramètre invalide |
| 404 | dépense ou route introuvable |
| 405 | verbe non autorisé sur cette adresse |
| 500 | erreur interne |

---

## Version 2 (recommandée)

| Verbe | Adresse | Description | Codes |
|-------|---------|-------------|-------|
| GET | `/api/v2/depenses` | liste paginée, filtrable par catégorie | 200, 400 |
| GET | `/api/v2/depenses/{id}` | une dépense | 200, 404 |
| POST | `/api/v2/depenses` | créer une dépense | 201, 400 |
| PUT | `/api/v2/depenses/{id}` | modifier une dépense | 200, 400, 404 |
| DELETE | `/api/v2/depenses/{id}` | supprimer une dépense (mise à la corbeille) | 204, 404 |

**Format d'une dépense**

```json
{
  "id_depense": 1,
  "id_category": 3,
  "category": "Logement",
  "montant": { "valeur": 350000, "devise": "MGA" },
  "label": "Loyer",
  "date": "2026-12-01"
}
```

**Format d'erreur**

```json
{ "erreur": { "code": "VALIDATION", "message": "Données invalides", "champs": { "label": "Le libellé est obligatoire." } } }
```

| `code` | HTTP | Quand |
|--------|------|-------|
| `VALIDATION` | 400 | données ou paramètre invalides ; `champs` donne un message par champ |
| `JSON_INVALIDE` | 400 | le corps n'est pas du JSON |
| `NOT_FOUND` | 404 | dépense ou route introuvable |
| `METHODE_NON_AUTORISEE` | 405 | verbe non autorisé |
| `ERREUR_INTERNE` | 500 | erreur du serveur |

`champs` n'est présent que pour `VALIDATION`.

### GET /api/v2/depenses

Paramètres facultatifs :

| Paramètre | Défaut | Règle |
|-----------|--------|-------|
| `page` | 1 | entier ; une valeur inférieure à 1 est ramenée à 1 |
| `limite` | 10 | entier entre 1 et 100 ; une valeur hors limites est ramenée dans l'intervalle |
| `categorie` | aucune | `id_category` ; 400 si ce n'est pas un nombre |

Tri : date décroissante, puis identifiant décroissant. `meta.total` est le nombre total de dépenses qui correspondent au filtre (toutes pages confondues). Une page au-delà de la fin renvoie `"data": []`.

```bash
curl -i "http://localhost:8000/api/v2/depenses?page=2&limite=2&categorie=1"
```

```
HTTP/1.1 200 OK

{"data":[{"id_depense":220,"id_category":1,"category":"Alimentation","montant":{"valeur":15000,"devise":"MGA"},"label":"Courses","date":"2026-12-15"},{"id_depense":218,"id_category":1,"category":"Alimentation","montant":{"valeur":15000,"devise":"MGA"},"label":"Courses","date":"2026-12-15"}],"meta":{"page":2,"limite":2,"total":36}}
```

Paramètre invalide :

```bash
curl -i "http://localhost:8000/api/v2/depenses?categorie=abc"
```

```
HTTP/1.1 400 Bad Request

{"erreur":{"code":"VALIDATION","message":"Paramètre invalide","champs":{"categorie":"Identifiant de catégorie attendu."}}}
```

### GET /api/v2/depenses/{id}

```bash
curl -i http://localhost:8000/api/v2/depenses/1
```

```
HTTP/1.1 200 OK

{"data":{"id_depense":1,"id_category":3,"category":"Logement","montant":{"valeur":350000,"devise":"MGA"},"label":"Loyer","date":"2026-12-01"}}
```

Dépense inexistante :

```bash
curl -i http://localhost:8000/api/v2/depenses/99999
```

```
HTTP/1.1 404 Not Found

{"erreur":{"code":"NOT_FOUND","message":"Dépense introuvable"}}
```

### POST /api/v2/depenses

Corps : `id_user`, `id_category`, `montant.valeur`, `label`, `date`. La `devise` envoyée est ignorée (toujours `MGA`).

```bash
curl -i -X POST http://localhost:8000/api/v2/depenses \
  -H "Content-Type: application/json" \
  -d '{"id_user":2,"id_category":1,"montant":{"valeur":15000,"devise":"MGA"},"label":"Courses","date":"2026-12-15"}'
```

```
HTTP/1.1 201 Created
Location: /api/v2/depenses/237

{"data":{"id_depense":237,"id_category":1,"category":"Alimentation","montant":{"valeur":15000,"devise":"MGA"},"label":"Courses","date":"2026-12-15"}}
```

Données invalides (toutes les erreurs sont renvoyées) :

```bash
curl -i -X POST http://localhost:8000/api/v2/depenses \
  -H "Content-Type: application/json" \
  -d '{"id_user":2,"montant":{"valeur":-5},"label":""}'
```

```
HTTP/1.1 400 Bad Request

{"erreur":{"code":"VALIDATION","message":"Données invalides","champs":{"label":"Le libellé est obligatoire.","montant":"Le montant doit être positif ou nul.","date":"La date est invalide.","id_category":"Choisissez une catégorie existante."}}}
```

Si `id_user` est absent ou n'existe pas : 400, `"champs":{"id_user":"Utilisateur inexistant."}`.

### PUT /api/v2/depenses/{id}

Même corps que `POST`. Tous les champs sont envoyés (remplacement complet).

```bash
curl -i -X PUT http://localhost:8000/api/v2/depenses/237 \
  -H "Content-Type: application/json" \
  -d '{"id_user":2,"id_category":1,"montant":{"valeur":18000,"devise":"MGA"},"label":"Courses","date":"2026-12-15"}'
```

```
HTTP/1.1 200 OK

{"data":{"id_depense":237,"id_category":1,"category":"Alimentation","montant":{"valeur":18000,"devise":"MGA"},"label":"Courses","date":"2026-12-15"}}
```

Dépense inexistante : 404, `{"erreur":{"code":"NOT_FOUND","message":"Dépense introuvable"}}`.

### DELETE /api/v2/depenses/{id}

La dépense part dans la corbeille de l'application (elle n'apparaît plus dans l'API).

```bash
curl -i -X DELETE http://localhost:8000/api/v2/depenses/237
```

```
HTTP/1.1 204 No Content
```

Dépense inexistante : 404, `{"erreur":{"code":"NOT_FOUND","message":"Dépense introuvable"}}`.

---

## Version 1 (dépréciée)

| Verbe | Adresse | Description | Codes |
|-------|---------|-------------|-------|
| GET | `/api/v1/depenses` | toutes les dépenses (sans pagination) | 200 |
| GET | `/api/v1/depenses/{id}` | une dépense | 200, 404 |
| POST | `/api/v1/depenses` | créer une dépense | 201, 400 |
| PUT | `/api/v1/depenses/{id}` | modifier une dépense | 200, 400, 404 |
| DELETE | `/api/v1/depenses/{id}` | supprimer une dépense (mise à la corbeille) | 204, 404 |

**Format d'une dépense** : `{"id_depense", "id_category", "category", "amount", "label", "date_depense"}`.

**Format d'erreur** : un seul message, pour la première erreur trouvée.

```json
{ "erreur": "label : Le libellé est obligatoire." }
```

### GET /api/v1/depenses

```bash
curl -i http://localhost:8000/api/v1/depenses
```

```
HTTP/1.1 200 OK

[{"id_depense":221,"id_category":1,"category":"Alimentation","amount":15000,"label":"Courses","date_depense":"2026-12-15"},{"id_depense":220, ...}]
```

Sans dépense, la réponse est `[]` (code 200).

### GET /api/v1/depenses/{id}

```bash
curl -i http://localhost:8000/api/v1/depenses/1
```

```
HTTP/1.1 200 OK

{"id_depense":1,"id_category":3,"category":"Logement","amount":350000,"label":"Loyer","date_depense":"2026-12-01"}
```

Dépense inexistante : 404, `{"erreur":"Dépense introuvable"}`.

### POST /api/v1/depenses

Corps : `id_user`, `id_category`, `amount`, `label`, `date_depense`.

```bash
curl -i -X POST http://localhost:8000/api/v1/depenses \
  -H "Content-Type: application/json" \
  -d '{"id_user":2,"id_category":1,"amount":15000,"label":"Courses","date_depense":"2026-12-15"}'
```

```
HTTP/1.1 201 Created
Location: /api/v1/depenses/236

{"id_depense":236,"id_category":1,"category":"Alimentation","amount":15000,"label":"Courses","date_depense":"2026-12-15"}
```

Données invalides :

```bash
curl -i -X POST http://localhost:8000/api/v1/depenses \
  -H "Content-Type: application/json" \
  -d '{"id_user":2,"amount":-5,"label":""}'
```

```
HTTP/1.1 400 Bad Request

{"erreur":"label : Le libellé est obligatoire."}
```

Autres erreurs 400 : `{"erreur":"Corps JSON invalide"}`, `{"erreur":"id_user : utilisateur inexistant"}`.

### PUT /api/v1/depenses/{id}

```bash
curl -i -X PUT http://localhost:8000/api/v1/depenses/236 \
  -H "Content-Type: application/json" \
  -d '{"id_user":2,"id_category":1,"amount":18000,"label":"Courses","date_depense":"2026-12-15"}'
```

```
HTTP/1.1 200 OK

{"id_depense":236,"id_category":1,"category":"Alimentation","amount":18000,"label":"Courses","date_depense":"2026-12-15"}
```

Dépense inexistante : 404, `{"erreur":"Dépense introuvable"}`.

### DELETE /api/v1/depenses/{id}

```bash
curl -i -X DELETE http://localhost:8000/api/v1/depenses/236
```

```
HTTP/1.1 204 No Content
```

Dépense inexistante : 404, `{"erreur":"Dépense introuvable"}`.

### Adresse inconnue

Toute adresse inconnue sous `/api` (par exemple une version qui n'existe pas, `/api/v9/depenses`) renvoie 404 en JSON :

```
HTTP/1.1 404 Not Found

{"erreur":"Ressource introuvable"}
```

Sous `/api/v2/`, l'erreur suit le format v2 : `{"erreur":{"code":"NOT_FOUND","message":"Ressource introuvable"}}`.

---

## Différences entre v1 et v2

| # | Changement | v1 | v2 |
|---|------------|----|----|
| 1 | Enveloppe de la réponse | `[ {...}, {...} ]` et `{...}` | `{ "data": [...], "meta": {...} }` et `{ "data": {...} }` |
| 2 | Nom du champ date | `date_depense` | `date` |
| 3 | Forme du montant | `"amount": 15000` | `"montant": { "valeur": 15000, "devise": "MGA" }` |
| 4 | Pagination | aucune (toute la liste) | `?page=1&limite=10` + `meta` (`page`, `limite`, `total`) |
| 5 | Filtre | aucun | `?categorie=<id_category>` |
| 6 | Format d'erreur | `{ "erreur": "champ : message" }` (première erreur) | `{ "erreur": { "code", "message", "champs" } }` (toutes les erreurs) |

Les données, les règles de validation et les codes HTTP sont les mêmes dans les deux versions.

## Calendrier

| Date | Étape |
|------|-------|
| 15/12/2026 | sortie de la v2 ; la v1 devient dépréciée |
| 30/06/2027 23:59:59 GMT | retrait de la v1 (`Sunset`) : `/api/v1` répondra 404 |

Les réponses de la v1 portent les en-têtes `Deprecation: true`, `Sunset: Wed, 30 Jun 2027 23:59:59 GMT` et `Link: </api/v2>; rel="successor-version"`.

## Migrer un client de la v1 vers la v2

1. Remplacer `/api/v1/` par `/api/v2/` dans toutes les adresses.
2. Lire les résultats dans `data` ; pour une liste, parcourir les pages avec `page` jusqu'à `meta.total`.
3. Lire `montant.valeur` au lieu de `amount`, et `date` au lieu de `date_depense`.
4. Envoyer `"montant": {"valeur": ...}` et `"date"` dans les `POST` et `PUT`.
5. Afficher les erreurs depuis `erreur.message` et `erreur.champs` (un message par champ).
