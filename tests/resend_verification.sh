#!/bin/sh
# End-to-end resend of the confirmation link (make up first).
# Usage: sh tests/resend_verification.sh

. "$(dirname "$0")/lib.sh"

create_verified_user verified
VERIFIED_EMAIL=$EMAIL

USER="unverified_$(date +%s)_$$"
EMAIL="$USER@example.com"
PASS="Password1"
TOKEN=$(csrf /register)
post /register -d "csrf=$TOKEN" -d "username=$USER" -d "email=$EMAIL" -d "password=$PASS" -d "password_confirm=$PASS" > /dev/null
OLD_LINK=$(latest_mail_path /verify)

echo "depuis la connexion"
TOKEN=$(csrf /login)
PAGE=$(curl -s -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "username=$USER" -d "password=$PASS" "$BASE/login")
check "compte non confirmé : lien de renvoi proposé" "$(echo "$PAGE" | grep -c 'href="/resend-verification"')" 1
PAGE=$(curl -s -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "username=$USER" -d "password=Wrong1234" "$BASE/login")
check "mauvais mot de passe : pas de lien de renvoi" "$(echo "$PAGE" | grep -c 'href="/resend-verification"')" 0

echo "formulaire"
check "page accessible -> 200" "$(status /resend-verification)" 200
TOKEN=$(csrf /resend-verification)
check "sans CSRF -> 403" "$(post /resend-verification -d "email=$EMAIL")" 403
check "email invalide -> refus" "$(post /resend-verification -d "csrf=$TOKEN" -d "email=nope")" refus
check "email en tableau -> refus" "$(post /resend-verification -d "csrf=$TOKEN" -d "email[]=x")" refus

echo "renvoi"
MAILS=$(mail_count)
BODY_UNVERIFIED=$(curl -s -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "email=$EMAIL" "$BASE/resend-verification")
check "un mail envoyé" "$(mail_count)" $((MAILS + 1))
NEW_LINK=$(latest_mail_path /verify)
check "nouveau lien différent" "$([ "$NEW_LINK" != "$OLD_LINK" ] && [ -n "$NEW_LINK" ] && echo yes)" yes

MAILS=$(mail_count)
BODY_UNKNOWN=$(curl -s -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "email=nobody_$EMAIL" "$BASE/resend-verification")
BODY_VERIFIED=$(curl -s -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "email=$VERIFIED_EMAIL" "$BASE/resend-verification")
check "aucun mail pour un inconnu ou un compte confirmé" "$(mail_count)" "$MAILS"
check "réponse identique inconnu / non confirmé" "$([ "$BODY_UNKNOWN" = "$BODY_UNVERIFIED" ] && echo same)" same
check "réponse identique confirmé / non confirmé" "$([ "$BODY_VERIFIED" = "$BODY_UNVERIFIED" ] && echo same)" same

echo "liens"
check "ancien lien invalide -> refus" "$(status "$OLD_LINK")" refus
check "nouveau lien -> 200" "$(status "$NEW_LINK")" 200
check "connexion possible" "$(login_as "$USER" "$PASS")" 302
check "connecté : /resend-verification redirige" "$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" "$BASE/resend-verification")" 302

finish
