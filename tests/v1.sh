#!/usr/bin/env bash
set -euo pipefail

BASE="${BASE:-http://localhost:8000/api/v1}"
created_id=""

cleanup() {
    if [[ -n "$created_id" ]]; then
        curl -sS -i -X DELETE "$BASE/commandes/$created_id" > /tmp/v1_nettoyage.http
    fi
}
trap cleanup EXIT

curl -sS -o /tmp/v1_liste.json -w '%{http_code}' "$BASE/commandes" > /tmp/v1_liste.status
curl -sS -o /tmp/v1_une.json -w '%{http_code}' "$BASE/commandes/1" > /tmp/v1_une.status
curl -sS -o /tmp/v1_introuvable.json -w '%{http_code}' "$BASE/commandes/999999" > /tmp/v1_introuvable.status
curl -sS -o /tmp/v1_route_inconnue.json -w '%{http_code}' "$BASE/inconnu" > /tmp/v1_route_inconnue.status

curl -sS -o /tmp/v1_creation.json -w '%{http_code}' -X POST "$BASE/commandes" \
    -H 'Content-Type: application/json' \
    -d '{"client":"Rakoto","montant":15000,"statut":"en_attente","date_cmd":"2026-12-15"}' \
    > /tmp/v1_creation.status
created_id="$(sed -n 's/.*"id":[[:space:]]*\([0-9][0-9]*\).*/\1/p' /tmp/v1_creation.json | tail -n 1)"

curl -sS -o /tmp/v1_validation.json -w '%{http_code}' -X POST "$BASE/commandes" \
    -H 'Content-Type: application/json' \
    -d '{"client":"","montant":-5}' \
    > /tmp/v1_validation.status
curl -sS -o /tmp/v1_put_introuvable.json -w '%{http_code}' -X PUT "$BASE/commandes/999999" \
    -H 'Content-Type: application/json' \
    -d '{"client":"Rakoto","montant":15000}' \
    > /tmp/v1_put_introuvable.status
curl -sS -o /tmp/v1_delete_introuvable.json -w '%{http_code}' \
    -X DELETE "$BASE/commandes/999999" > /tmp/v1_delete_introuvable.status
