#!/bin/sh
# End-to-end password reset flow against the running stack (make up first).
# Usage: sh tests/password_reset.sh

. "$(dirname "$0")/lib.sh"

NEW_PASS="NewPassword2"

create_verified_user reset

echo "demande de lien"
check "page accessible -> 200" "$(status /forgot-password)" 200
TOKEN=$(csrf /forgot-password)
check "sans CSRF -> 403" "$(post /forgot-password -d "email=$EMAIL")" 403
check "email invalide -> refus" "$(post /forgot-password -d "csrf=$TOKEN" -d "email=nope")" refus
check "email en tableau -> refus, pas de crash" "$(post /forgot-password -d "csrf=$TOKEN" -d "email[]=x")" refus

BODY_KNOWN=$(curl -s -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "email=$EMAIL" "$BASE/forgot-password")
RESET_PATH=$(latest_mail_path /reset-password)
check "lien reçu par email" "$(echo "$RESET_PATH" | grep -c "^/reset-password?token=")" 1
BODY_UNKNOWN=$(curl -s -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "email=nobody_$EMAIL" "$BASE/forgot-password")
check "réponse identique email connu / inconnu" "$([ "$BODY_KNOWN" = "$BODY_UNKNOWN" ] && echo same)" same
check "aucun email envoyé pour un inconnu" "$(latest_mail_path /reset-password)" "$RESET_PATH"
check "token stocké hashé" "$(sql "SELECT COUNT(*) FROM users WHERE username = '$USER' AND reset_token = SHA2('${RESET_PATH#*token=}', 256)" | tr -d '[:space:]')" 1

echo "formulaire de réinitialisation"
check "token invalide -> refus" "$(status '/reset-password?token=nope')" refus
check "token inconnu -> refus" "$(status "/reset-password?token=$(printf '%064d' 0)")" refus
check "lien valide -> 200" "$(status "$RESET_PATH")" 200
TOKEN=$(csrf "$RESET_PATH")
RAW=${RESET_PATH#*token=}
check "sans CSRF -> 403" "$(post /reset-password -d "token=$RAW" -d "password=$NEW_PASS" -d "password_confirm=$NEW_PASS")" 403
check "mot de passe faible -> refus" "$(post /reset-password -d "csrf=$TOKEN" -d "token=$RAW" -d "password=weak" -d "password_confirm=weak")" refus
check "confirmation différente -> refus" "$(post /reset-password -d "csrf=$TOKEN" -d "token=$RAW" -d "password=$NEW_PASS" -d "password_confirm=Other1234")" refus
check "token falsifié en POST -> refus" "$(post /reset-password -d "csrf=$TOKEN" -d "token=$(printf '%064d' 0)" -d "password=$NEW_PASS" -d "password_confirm=$NEW_PASS")" refus
check "réinitialisation valide -> 200" "$(post /reset-password -d "csrf=$TOKEN" -d "token=$RAW" -d "password=$NEW_PASS" -d "password_confirm=$NEW_PASS")" 200
check "lien déjà utilisé -> refus" "$(status "$RESET_PATH")" refus

echo "connexion après réinitialisation"
TOKEN=$(csrf /login)
check "ancien mot de passe refusé -> refus" "$(post /login -d "csrf=$TOKEN" -d "username=$USER" -d "password=$PASS")" refus
check "nouveau mot de passe accepté -> 302" "$(post /login -d "csrf=$TOKEN" -d "username=$USER" -d "password=$NEW_PASS")" 302
TOKEN=$(csrf /)
post /logout -d "csrf=$TOKEN" > /dev/null

echo "expiration"
TOKEN=$(csrf /forgot-password)
post /forgot-password -d "csrf=$TOKEN" -d "email=$EMAIL" > /dev/null
RESET_PATH=$(latest_mail_path /reset-password)
check "lien frais -> 200" "$(status "$RESET_PATH")" 200
sql "UPDATE users SET reset_expires = NOW() - INTERVAL 1 SECOND WHERE username = '$USER'"
check "lien expiré -> refus" "$(status "$RESET_PATH")" refus
TOKEN=$(csrf /login)
check "lien expiré en POST -> refus" "$(post /reset-password -d "csrf=$TOKEN" -d "token=${RESET_PATH#*token=}" -d "password=Another3x" -d "password_confirm=Another3x")" refus

echo "nouvelle demande invalide l'ancien lien"
TOKEN=$(csrf /forgot-password)
post /forgot-password -d "csrf=$TOKEN" -d "email=$EMAIL" > /dev/null
FIRST=$(latest_mail_path /reset-password)
post /forgot-password -d "csrf=$TOKEN" -d "email=$EMAIL" > /dev/null
SECOND=$(latest_mail_path /reset-password)
check "ancien lien -> refus" "$(status "$FIRST")" refus
check "nouveau lien -> 200" "$(status "$SECOND")" 200

finish
