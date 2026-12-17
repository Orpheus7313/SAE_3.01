#!/usr/bin/env bash
# Tests de fumée : le site démarre et chaque page principale répond 200,
# sans erreur PHP affichée. S'arrête au premier problème.
# Prérequis : base créée avec database/schema.sql et database/seed.sql,
# et serveur PHP lancé (voir la section « Intégration continue » du README).
set -euo pipefail

BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
cd "$(dirname "$0")/.."
page=$(mktemp)
trap 'rm -f "$page"' EXIT

# verifier <code attendu> <chemin> [identifiant de session]
verifier() {
    local attendu=$1 chemin=$2 session=${3:-} code
    code=$(curl -s -o "$page" -w '%{http_code}' --max-time 20 \
        -H "Cookie: PHPSESSID=$session" "$BASE_URL$chemin") || code=000

    if [ "$code" != "$attendu" ]; then
        echo "ÉCHEC  $chemin : code $code au lieu de $attendu"
        head -c 1000 "$page"
        exit 1
    fi
    if grep -nE 'Fatal error|Parse error|Warning:' "$page"; then
        echo "ÉCHEC  $chemin : erreur PHP affichée dans la page"
        exit 1
    fi
    echo "OK     $chemin ($code)"
}

echo "== Sans connexion"
verifier 200 /connexion
verifier 302 /accueil          # redirigé vers la connexion
verifier 404 /page-inexistante

echo "== Étudiant"
s=$(php tests/smoke-session.php 1 ETUDIANT)
verifier 200 /accueil "$s"
verifier 200 /accueil_en "$s"
verifier 200 /depot "$s"
verifier 200 /historique "$s"
verifier 200 /details-justificatif "$s"
verifier 403 /depot-absences "$s"   # réservé au secrétariat

echo "== Enseignant"
s=$(php tests/smoke-session.php 2 ENSEIGNANT)
verifier 200 /accueil "$s"
verifier 200 /historique-decisions "$s"

echo "== Enseignant responsable"
s=$(php tests/smoke-session.php 3 ENSEIGNANT_RESPONSABLE)
verifier 200 /accueil "$s"
verifier 200 /historique-decisions "$s"
verifier 200 /traiter-justificatifs "$s"
verifier 200 /details-justificatif "$s"
verifier 200 /rattrapages "$s"
verifier 200 "/absents?id_cours=1" "$s"

echo "== Secrétaire"
s=$(php tests/smoke-session.php 4 SECRETAIRE)
verifier 200 /accueil "$s"
verifier 200 /depot-absences "$s"

echo "Toutes les pages répondent correctement."
