#!/bin/bash
# Tests de l'API v2 (partie 7 du TP Webservice).
#
# Chaque appel affiche le code HTTP obtenu, le code attendu et OK / ÉCHEC.
# Usage : bash tests/v2.sh
#         PORT=8081 bash tests/v2.sh      (si le serveur n'est pas sur 8000)

PORT=${PORT:-8000}
BASE="http://localhost:$PORT/api/v2"
ID_EXISTANT=1   # dépense « Loyer » de l'utilisateur 2 (seed.sql)
ECHECS=0
CORPS=$(mktemp)
trap 'rm -f "$CORPS"' EXIT

# verifier <titre> <code attendu> <texte attendu dans le corps> <options curl...>
verifier() {
    local titre=$1 attendu=$2 texte=$3
    shift 3
    local code
    code=$(curl -s -o "$CORPS" -w '%{http_code}' "$@")
    if [ "$code" = "$attendu" ] && { [ -z "$texte" ] || grep -q -- "$texte" "$CORPS"; }; then
        echo "OK     $titre ($code)"
    else
        echo "ÉCHEC  $titre : HTTP $code, attendu $attendu contenant $texte"
        head -c 300 "$CORPS"; echo
        ECHECS=$((ECHECS + 1))
    fi
}

JSON=(-H "Content-Type: application/json")

# Lecture
verifier "liste : enveloppe data + meta"      200 '"meta":{"page":1,"limite":10,"total":' "$BASE/depenses"
verifier "liste : pagination"                 200 '"meta":{"page":2,"limite":5,'        "$BASE/depenses?page=2&limite=5"
verifier "liste : filtre categorie"           200 '"id_category":1,'                   "$BASE/depenses?categorie=1&limite=3"
verifier "liste : page au-delà de la fin"     200 '"data":\[\]'                        "$BASE/depenses?page=9999"
verifier "liste : limite bornée à 100"        200 '"limite":100'                       "$BASE/depenses?limite=1000"
verifier "liste : limite=0 et page=-1"        200 '"meta":{"page":1,"limite":1,'       "$BASE/depenses?limite=0&page=-1"
verifier "liste : categorie invalide"         400 '"code":"VALIDATION"'               "$BASE/depenses?categorie=abc"
verifier "une dépense : montant + date"       200 '"montant":{"valeur":350000,"devise":"MGA"}' "$BASE/depenses/$ID_EXISTANT"
verifier "dépense inexistante"                404 '"code":"NOT_FOUND"'                "$BASE/depenses/99999"
verifier "route inconnue"                     404 '"code":"NOT_FOUND"'                "$BASE/inconnu"

# Écriture
verifier "création : JSON invalide"           400 '"code":"JSON_INVALIDE"'            -X POST "$BASE/depenses" "${JSON[@]}" -d 'pas du json'
verifier "création : validation par champ"    400 '"champs":{"label":'                -X POST "$BASE/depenses" "${JSON[@]}" \
    -d '{"id_user":2,"montant":{"valeur":-5},"label":""}'
verifier "création : utilisateur inexistant"  400 '"id_user":'                        -X POST "$BASE/depenses" "${JSON[@]}" \
    -d '{"id_user":9999,"id_category":1,"montant":{"valeur":1},"label":"x","date":"2026-12-15"}'

verifier "création"                           201 '"label":"Test v2.sh"'              -X POST "$BASE/depenses" "${JSON[@]}" \
    -d '{"id_user":2,"id_category":1,"montant":{"valeur":15000,"devise":"MGA"},"label":"Test v2.sh","date":"2026-12-15"}'
ID_CREE=$(grep -o '"id_depense":[0-9]*' "$CORPS" | grep -o '[0-9]*$')

verifier "modification"                       200 '"valeur":18000'                    -X PUT "$BASE/depenses/$ID_CREE" "${JSON[@]}" \
    -d '{"id_user":2,"id_category":1,"montant":{"valeur":18000,"devise":"MGA"},"label":"Test v2.sh","date":"2026-12-15"}'
verifier "modification : inexistante"         404 '"code":"NOT_FOUND"'                -X PUT "$BASE/depenses/99999" "${JSON[@]}" \
    -d '{"id_user":2,"id_category":1,"montant":{"valeur":1},"label":"x","date":"2026-12-15"}'
verifier "suppression"                        204 ''                                   -X DELETE "$BASE/depenses/$ID_CREE"
verifier "suppression : inexistante"          404 '"code":"NOT_FOUND"'                -X DELETE "$BASE/depenses/99999"

echo
if [ "$ECHECS" -eq 0 ]; then
    echo "OK : tous les tests de la v2 passent."
else
    echo "ÉCHEC : $ECHECS test(s) en erreur."
    exit 1
fi
