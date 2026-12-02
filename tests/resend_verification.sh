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

echo "from the login page"
TOKEN=$(csrf /login)
PAGE=$(curl -s -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "username=$USER" -d "password=$PASS" "$BASE/login")
check "unconfirmed account: resend link offered" "$(echo "$PAGE" | grep -c 'href="/resend-verification"')" 1
PAGE=$(curl -s -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "username=$USER" -d "password=Wrong1234" "$BASE/login")
check "wrong password: no resend link" "$(echo "$PAGE" | grep -c 'href="/resend-verification"')" 0

echo "form"
check "page available -> 200" "$(status /resend-verification)" 200
TOKEN=$(csrf /resend-verification)
check "no CSRF -> 403" "$(post /resend-verification -d "email=$EMAIL")" 403
check "invalid email -> refused" "$(post /resend-verification -d "csrf=$TOKEN" -d "email=nope")" refused
check "array email -> refused" "$(post /resend-verification -d "csrf=$TOKEN" -d "email[]=x")" refused

echo "resend"
MAILS=$(mail_count)
BODY_UNVERIFIED=$(curl -s -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "email=$EMAIL" "$BASE/resend-verification")
check "one email sent" "$(mail_count)" $((MAILS + 1))
NEW_LINK=$(latest_mail_path /verify)
check "new link is different" "$([ "$NEW_LINK" != "$OLD_LINK" ] && [ -n "$NEW_LINK" ] && echo yes)" yes

MAILS=$(mail_count)
BODY_UNKNOWN=$(curl -s -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "email=nobody_$EMAIL" "$BASE/resend-verification")
BODY_VERIFIED=$(curl -s -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "email=$VERIFIED_EMAIL" "$BASE/resend-verification")
check "no email for an unknown or confirmed account" "$(mail_count)" "$MAILS"
check "same answer for unknown / unconfirmed" "$([ "$BODY_UNKNOWN" = "$BODY_UNVERIFIED" ] && echo same)" same
check "same answer for confirmed / unconfirmed" "$([ "$BODY_VERIFIED" = "$BODY_UNVERIFIED" ] && echo same)" same

echo "links"
check "old link invalid -> refused" "$(status "$OLD_LINK")" refused
check "new link -> 200" "$(status "$NEW_LINK")" 200
check "login works" "$(login_as "$USER" "$PASS")" 302
check "logged in: /resend-verification redirects" "$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" "$BASE/resend-verification")" 302

finish
