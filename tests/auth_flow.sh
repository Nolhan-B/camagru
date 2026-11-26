#!/bin/sh
# End-to-end auth flow against the running stack (make up first).
# Usage: sh tests/auth_flow.sh

BASE=${BASE:-http://localhost:8080}
MAILPIT=${MAILPIT:-http://localhost:8025}
JAR=$(mktemp)
trap 'rm -f "$JAR"' EXIT

USER="test_$(date +%s)"
EMAIL="$USER@example.com"
PASS="Password1"
FAILURES=0

check() {
    if [ "$2" = "$3" ]; then
        echo "  ok   $1"
    else
        echo "  FAIL $1 (attendu $3, obtenu $2)"
        FAILURES=$((FAILURES + 1))
    fi
}

# GET a page and extract the CSRF token from the form
csrf() {
    curl -s -b "$JAR" -c "$JAR" "$BASE$1" | sed -n 's/.*name="csrf" value="\([a-f0-9]*\)".*/\1/p' | head -n 1
}

# POST a form, print the HTTP status
post() {
    path=$1
    shift
    curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" "$@" "$BASE$path"
}

echo "inscription"
TOKEN=$(csrf /register)
check "sans token CSRF -> 403" "$(post /register --data-urlencode "username=$USER")" 403
check "mot de passe faible -> 422" "$(post /register -d "csrf=$TOKEN" -d "username=$USER" -d "email=$EMAIL" -d "password=weak" -d "password_confirm=weak")" 422
check "champ en tableau -> 422, pas de crash" "$(post /register -d "csrf=$TOKEN" -d "username[]=x" -d "email=$EMAIL" -d "password=$PASS" -d "password_confirm=$PASS")" 422
check "inscription valide -> 200" "$(post /register -d "csrf=$TOKEN" -d "username=$USER" -d "email=$EMAIL" --data-urlencode "password=$PASS" --data-urlencode "password_confirm=$PASS")" 200
check "pseudo déjà pris -> 422" "$(post /register -d "csrf=$TOKEN" -d "username=$USER" -d "email=other_$EMAIL" -d "password=$PASS" -d "password_confirm=$PASS")" 422

echo "connexion avant confirmation"
TOKEN=$(csrf /login)
check "compte non confirmé -> 403" "$(post /login -d "csrf=$TOKEN" -d "username=$USER" -d "password=$PASS")" 403

echo "confirmation"
LINK=$(curl -s "$MAILPIT/api/v1/message/latest" | grep -o 'http[^" \\]*/verify?token=[a-f0-9]*' | head -n 1)
check "lien reçu par email" "$(echo "$LINK" | grep -c "/verify?token=")" 1
VERIFY_PATH=${LINK#"$BASE"}
check "token invalide -> 400" "$(curl -s -o /dev/null -w '%{http_code}' "$BASE/verify?token=nope")" 400
check "lien valide -> 200" "$(curl -s -o /dev/null -w '%{http_code}' "$BASE$VERIFY_PATH")" 200
check "lien déjà utilisé -> 400" "$(curl -s -o /dev/null -w '%{http_code}' "$BASE$VERIFY_PATH")" 400

echo "connexion"
TOKEN=$(csrf /login)
check "mauvais mot de passe -> 401" "$(post /login -d "csrf=$TOKEN" -d "username=$USER" -d "password=Wrong1234")" 401
check "utilisateur inconnu -> 401" "$(post /login -d "csrf=$TOKEN" -d "username=nobody_$USER" -d "password=$PASS")" 401
SESSION_BEFORE=$(grep PHPSESSID "$JAR" | awk '{print $7}')
check "bons identifiants -> 302" "$(post /login -d "csrf=$TOKEN" -d "username=$USER" -d "password=$PASS")" 302
SESSION_AFTER=$(grep PHPSESSID "$JAR" | awk '{print $7}')
check "id de session régénéré" "$([ "$SESSION_BEFORE" != "$SESSION_AFTER" ] && echo yes)" yes
check "/login redirige une fois connecté" "$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" "$BASE/login")" 302

echo "déconnexion"
TOKEN=$(csrf /)
check "logout sans CSRF -> 403" "$(post /logout -d "csrf=")" 403
check "logout -> 302" "$(post /logout -d "csrf=$TOKEN")" 302
check "/login accessible après logout" "$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" "$BASE/login")" 200

echo
if [ "$FAILURES" -eq 0 ]; then
    echo "Tous les tests passent."
else
    echo "$FAILURES test(s) en échec."
    exit 1
fi
