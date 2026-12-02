#!/bin/sh
# Login rate limit (make up first). Usage: sh tests/rate_limit.sh

. "$(dirname "$0")/lib.sh"

attempts() {
    sql "SELECT COUNT(*) FROM login_attempts" | tr -d '[:space:]'
}
# 1 if this login is refused by the rate limit, 0 otherwise: blocked USERNAME PASSWORD
blocked() {
    curl -s -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" --data-urlencode "username=$1" -d "password=$2" "$BASE/login" | grep -c 'Trop de tentatives'
}

create_verified_user other
OTHER=$USER
create_verified_user limit
TOKEN=$(csrf /login)

echo "par compte"
for i in 1 2 3 4 5; do
    check "échec $i : pas bloqué" "$(blocked "$USER" Wrong1234)" 0
done
check "6e essai bloqué" "$(blocked "$USER" Wrong1234)" 1
check "bon mot de passe bloqué aussi" "$(blocked "$USER" "$PASS")" 1
check "majuscules : même compteur" "$(blocked "$(echo "$USER" | tr a-z A-Z)" "$PASS")" 1
check "les essais bloqués ne s'ajoutent pas" "$(attempts)" 5
check "un autre compte passe" "$(login_as "$OTHER" "$PASS")" 302
check "connexion réussie : son compteur est vidé" "$(attempts)" 5
TOKEN=$(csrf /)
post /logout -d "csrf=$TOKEN" > /dev/null

echo "fin du blocage"
sql "UPDATE login_attempts SET created_at = NOW() - INTERVAL 16 MINUTE"
check "après 15 minutes -> 302" "$(login_as "$USER" "$PASS")" 302
TOKEN=$(csrf /)
post /logout -d "csrf=$TOKEN" > /dev/null
TOKEN=$(csrf /login)
for i in 1 2 3 4 5; do blocked "$USER" Wrong1234 > /dev/null; done
check "de nouveau bloqué" "$(blocked "$USER" "$PASS")" 1
TOKEN=$(csrf /forgot-password)
post /forgot-password -d "csrf=$TOKEN" -d "email=$EMAIL" > /dev/null
RESET=$(latest_mail_path /reset-password)
post /reset-password -d "csrf=$TOKEN" -d "token=${RESET#*token=}" -d "password=NewPass123" -d "password_confirm=NewPass123" > /dev/null
check "après réinitialisation -> 302" "$(login_as "$USER" NewPass123)" 302
TOKEN=$(csrf /)
post /logout -d "csrf=$TOKEN" > /dev/null

echo "par IP"
sql "DELETE FROM login_attempts"
TOKEN=$(csrf /login)
i=0
while [ $i -lt 30 ]; do
    blocked "spray_$i" Wrong1234 > /dev/null
    i=$((i + 1))
done
check "31e compte différent bloqué" "$(blocked spray_31 Wrong1234)" 1

echo "requêtes parallèles"
sql "DELETE FROM login_attempts"
i=0
while [ $i -lt 15 ]; do
    # No cookie file: PHP locks a session, which would run them one by one
    (J=$(mktemp); T=$(curl -s -c "$J" "$BASE/login" | sed -n 's/.*name="csrf" value="\([a-f0-9]*\)".*/\1/p' | head -n 1)
     curl -s -o /dev/null -b "$J" -d "csrf=$T" -d "username=$USER" -d "password=Wrong1234" "$BASE/login"; rm -f "$J") &
    i=$((i + 1))
done
wait
check "5 essais comptés au maximum" "$(attempts)" 5
sql "DELETE FROM login_attempts"

finish
