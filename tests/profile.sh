#!/bin/sh
# End-to-end profile settings against the running stack (make up first).
# Usage: sh tests/profile.sh

. "$(dirname "$0")/lib.sh"

create_verified_user other
OTHER_USER=$USER
OTHER_EMAIL=$EMAIL
create_verified_user profile

echo "accès"
check "GET /profile déconnecté -> 302" "$(status /profile)" 302
check "redirige vers /login" "$(curl -s -o /dev/null -w '%{redirect_url}' "$BASE/profile" | sed 's#.*/login#/login#')" /login
check "message poli sur /login" "$(curl -s -L -b "$JAR" -c "$JAR" "$BASE/profile" | grep -c 'Connecte-toi pour accéder à cette page.')" 1
check "POST déconnecté -> 302" "$(curl -s -o /dev/null -w '%{http_code}' -d 'username=x' "$BASE/profile/username")" 302
check "connexion -> 302" "$(login_as "$USER" "$PASS")" 302
PAGE=$(curl -s -b "$JAR" -c "$JAR" "$BASE/profile")
check "GET /profile connecté" "$(echo "$PAGE" | grep -c '<h1>Mon profil</h1>')" 1
UUID=$(user_field uuid)
check "bouton profil public" "$(echo "$PAGE" | grep -c "href=\"/users?id=$UUID\"")" 1
TOKEN=$(csrf /profile)

echo "nom d'utilisateur"
check "sans CSRF -> 403" "$(post /profile/username -d "username=x_$USER")" 403
check "invalide -> refus" "$(post /profile/username -d "csrf=$TOKEN" -d "username=a b")" refus
check "en tableau -> refus" "$(post /profile/username -d "csrf=$TOKEN" -d "username[]=x")" refus
check "déjà pris -> refus" "$(post /profile/username -d "csrf=$TOKEN" -d "username=$OTHER_USER")" refus
check "inchangé -> 302" "$(post /profile/username -d "csrf=$TOKEN" -d "username=$USER")" 302
NEW_USER="n$USER"
check "valide -> 302" "$(post /profile/username -d "csrf=$TOKEN" -d "username=$NEW_USER")" 302
check "message flash affiché" "$(curl -s -b "$JAR" -c "$JAR" "$BASE/profile" | grep -c 'Nom d&#039;utilisateur modifié.')" 1
check "flash affiché une seule fois" "$(curl -s -b "$JAR" -c "$JAR" "$BASE/profile" | grep -c 'Nom d&#039;utilisateur modifié.')" 0
USER=$NEW_USER

echo "email"
NEW_EMAIL="new_$EMAIL"
check "invalide -> refus" "$(post /profile/email -d "csrf=$TOKEN" -d "email=nope" -d "current_password=$PASS")" refus
check "mauvais mot de passe -> refus" "$(post /profile/email -d "csrf=$TOKEN" -d "email=$NEW_EMAIL" -d "current_password=Wrong1234")" refus
check "adresse actuelle -> refus" "$(post /profile/email -d "csrf=$TOKEN" -d "email=$EMAIL" -d "current_password=$PASS")" refus
check "déjà utilisée -> refus" "$(post /profile/email -d "csrf=$TOKEN" -d "email=$OTHER_EMAIL" -d "current_password=$PASS")" refus
check "valide -> 302" "$(post /profile/email -d "csrf=$TOKEN" -d "email=$NEW_EMAIL" -d "current_password=$PASS")" 302
check "email actuel inchangé avant confirmation" "$(user_field email)" "$EMAIL"
check "adresse en attente enregistrée" "$(user_field pending_email)" "$NEW_EMAIL"
check "mail envoyé à la nouvelle adresse" "$(curl -s "$MAILPIT/api/v1/message/latest" | grep -c "\"Address\":\"$NEW_EMAIL\"")" 1
VERIFY=$(latest_mail_path /verify)
check "lien de confirmation -> 200" "$(status "$VERIFY")" 200
check "email remplacé" "$(user_field email)" "$NEW_EMAIL"
check "plus d'adresse en attente" "$(user_field pending_email)" NULL
check "lien déjà utilisé -> refus" "$(status "$VERIFY")" refus
EMAIL=$NEW_EMAIL

echo "email pris entre la demande et la confirmation"
RACE_EMAIL="race_$EMAIL"
post /profile/email -d "csrf=$TOKEN" -d "email=$RACE_EMAIL" -d "current_password=$PASS" > /dev/null
VERIFY=$(latest_mail_path /verify)
sql "UPDATE users SET email = '$RACE_EMAIL' WHERE username = '$OTHER_USER'"
check "confirmation -> refus" "$(status "$VERIFY")" refus
check "email conservé" "$(user_field email)" "$EMAIL"

echo "mot de passe"
NEW_PASS="NewPassword2"
check "mauvais mot de passe actuel -> refus" "$(post /profile/password -d "csrf=$TOKEN" -d "current_password=Wrong1234" -d "password=$NEW_PASS" -d "password_confirm=$NEW_PASS")" refus
check "faible -> refus" "$(post /profile/password -d "csrf=$TOKEN" -d "current_password=$PASS" -d "password=weak" -d "password_confirm=weak")" refus
check "confirmation différente -> refus" "$(post /profile/password -d "csrf=$TOKEN" -d "current_password=$PASS" -d "password=$NEW_PASS" -d "password_confirm=Other1234")" refus
sql "UPDATE users SET reset_token = REPEAT('a', 64), reset_expires = NOW() + INTERVAL 1 HOUR WHERE username = '$USER'"
SESSION_BEFORE=$(grep PHPSESSID "$JAR" | awk '{print $7}')
check "valide -> 302" "$(post /profile/password -d "csrf=$TOKEN" -d "current_password=$PASS" -d "password=$NEW_PASS" -d "password_confirm=$NEW_PASS")" 302
SESSION_AFTER=$(grep PHPSESSID "$JAR" | awk '{print $7}')
check "id de session régénéré" "$([ "$SESSION_BEFORE" != "$SESSION_AFTER" ] && echo yes)" yes
check "lien de réinitialisation en cours invalidé" "$(user_field reset_token)" NULL
check "toujours connecté" "$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" "$BASE/profile")" 200
TOKEN=$(csrf /profile)
post /logout -d "csrf=$TOKEN" > /dev/null
check "ancien mot de passe refusé" "$(login_as "$USER" "$PASS")" refus
check "nouveau mot de passe accepté" "$(login_as "$USER" "$NEW_PASS")" 302
TOKEN=$(csrf /profile)

echo "notifications"
check "activées par défaut" "$(user_field notify_comments)" 1
check "décocher -> 302" "$(post /profile/notifications -d "csrf=$TOKEN")" 302
check "désactivées en base" "$(user_field notify_comments)" 0
check "case décochée à l'affichage" "$(curl -s -b "$JAR" -c "$JAR" "$BASE/profile" | tr -d '\n' | grep -c 'value="1"[[:space:]]*checked')" 0
check "cocher -> 302" "$(post /profile/notifications -d "csrf=$TOKEN" -d "notify_comments=1")" 302
check "activées en base" "$(user_field notify_comments)" 1
check "case cochée à l'affichage" "$(curl -s -b "$JAR" -c "$JAR" "$BASE/profile" | tr -d '\n' | grep -c 'value="1"[[:space:]]*checked')" 1

echo "compte supprimé pendant la session"
sql "DELETE FROM users WHERE username = '$USER'"
check "GET /profile -> 302" "$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" "$BASE/profile")" 302

finish
