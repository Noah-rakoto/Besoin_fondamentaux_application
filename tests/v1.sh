#!/bin/bash
# Test de non-régression de l'API v1 (partie 7 du TP Webservice).
#
# 1er lancement  : enregistre les réponses dans tests/reference_v1/ (la référence).
# Lancements suivants : enregistre dans tests/resultats_v1/ et compare avec la référence.
#   → la v1 ne doit pas changer d'un octet après l'ajout de la v2.
#
# Usage : bash tests/v1.sh
#         PORT=8081 bash tests/v1.sh      (si le serveur n'est pas sur 8000)
# Serveur : php -S localhost:8000 -t public
#
# Seuls le corps et le code HTTP sont comparés (pas les en-têtes, voir partie 8).
# L'id de la dépense créée change à chaque lancement : il est remplacé par "ID".

cd "$(dirname "$0")" || exit 1

PORT=${PORT:-8000}
BASE="http://localhost:$PORT/api/v1"
ID_EXISTANT=1   # dépense « Loyer » de l'utilisateur 2 (seed.sql)

if [ -d reference_v1 ]; then
    OUT=resultats_v1
else
    OUT=reference_v1
fi
mkdir -p "$OUT"

# appel <nom> <options curl...> : enregistre le corps puis le code HTTP
appel() {
    local nom=$1
    shift
    curl -s -w '\nHTTP %{http_code}\n' "$@" > "$OUT/$nom.txt"
}

# 1. Liste
appel 1_liste "$BASE/depenses"

# 2. Une dépense
appel 2_une "$BASE/depenses/$ID_EXISTANT"

# 3. Dépense inexistante (404)
appel 3_introuvable "$BASE/depenses/99999"

# 4. Validation (400)
appel 4_validation -X POST "$BASE/depenses" \
    -H "Content-Type: application/json" \
    -d '{"id_user":2,"id_category":1,"amount":-5,"label":"","date_depense":"2026-12-15"}'

# 5. Corps JSON invalide (400)
appel 5_json_invalide -X POST "$BASE/depenses" \
    -H "Content-Type: application/json" \
    -d 'pas du json'

# 6. Création (201)
appel 6_creation -X POST "$BASE/depenses" \
    -H "Content-Type: application/json" \
    -d '{"id_user":2,"id_category":1,"amount":15000,"label":"Test v1.sh","date_depense":"2026-12-15"}'

ID_CREE=$(grep -o '"id_depense":[0-9]*' "$OUT/6_creation.txt" | grep -o '[0-9]*$')
sed -i 's/"id_depense":[0-9]*/"id_depense":"ID"/' "$OUT/6_creation.txt"

# 7. Suppression de la dépense créée (204)
appel 7_suppression -X DELETE "$BASE/depenses/$ID_CREE"

# 8. Suppression d'une dépense inexistante (404)
appel 8_suppression_introuvable -X DELETE "$BASE/depenses/99999"

if [ "$OUT" = reference_v1 ]; then
    echo "Référence enregistrée dans tests/reference_v1/ (relancez le script pour comparer)."
    exit 0
fi

if diff -r reference_v1 resultats_v1; then
    echo "OK : la v1 n'a pas changé."
else
    echo "ÉCHEC : la v1 a changé (voir les différences ci-dessus)."
    exit 1
fi
