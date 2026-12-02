#!/bin/sh
# End-to-end auth flow against the running stack (make up first).
# Usage: sh tests/auth_flow.sh

. "$(dirname "$0")/lib.sh"

USER="test_$(date +%s)_$$"
EMAIL="$USER@example.com"
PASS="Password1"

echo "registration"
TOKEN=$(csrf /register)
check "no CSRF token -> 403" "$(post /register --data-urlencode "username=$USER")" 403
check "weak password -> refused" "$(post /register -d "csrf=$TOKEN" -d "username=$USER" -d "email=$EMAIL" -d "password=weak" -d "password_confirm=weak")" refused
check "array field -> refused, no crash" "$(post /register -d "csrf=$TOKEN" -d "username[]=x" -d "email=$EMAIL" -d "password=$PASS" -d "password_confirm=$PASS")" refused
check "valid registration -> 200" "$(post /register -d "csrf=$TOKEN" -d "username=$USER" -d "email=$EMAIL" --data-urlencode "password=$PASS" --data-urlencode "password_confirm=$PASS")" 200
check "username taken -> refused" "$(post /register -d "csrf=$TOKEN" -d "username=$USER" -d "email=other_$EMAIL" -d "password=$PASS" -d "password_confirm=$PASS")" refused

echo "login before confirmation"
TOKEN=$(csrf /login)
check "unconfirmed account -> refused" "$(post /login -d "csrf=$TOKEN" -d "username=$USER" -d "password=$PASS")" refused

echo "confirmation"
LINK=$(curl -s "$MAILPIT/api/v1/message/latest" | grep -o 'http[^" \\]*/verify?token=[a-f0-9]*' | head -n 1)
check "link received by email" "$(echo "$LINK" | grep -c "/verify?token=")" 1
VERIFY_PATH=${LINK#"$BASE"}
check "invalid token -> refused" "$(status "/verify?token=nope")" refused
check "valid link -> 200" "$(curl -s -o /dev/null -w '%{http_code}' "$BASE$VERIFY_PATH")" 200
check "link already used -> refused" "$(status "$VERIFY_PATH")" refused

echo "login"
TOKEN=$(csrf /login)
check "wrong password -> refused" "$(post /login -d "csrf=$TOKEN" -d "username=$USER" -d "password=Wrong1234")" refused
check "unknown user -> refused" "$(post /login -d "csrf=$TOKEN" -d "username=nobody_$USER" -d "password=$PASS")" refused
SESSION_BEFORE=$(grep PHPSESSID "$JAR" | awk '{print $7}')
check "correct credentials -> 302" "$(post /login -d "csrf=$TOKEN" -d "username=$USER" -d "password=$PASS")" 302
SESSION_AFTER=$(grep PHPSESSID "$JAR" | awk '{print $7}')
check "session id regenerated" "$([ "$SESSION_BEFORE" != "$SESSION_AFTER" ] && echo yes)" yes
check "/login redirects once logged in" "$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" "$BASE/login")" 302

echo "logout"
TOKEN=$(csrf /)
check "logout without CSRF -> 403" "$(post /logout -d "csrf=")" 403
check "logout -> 302" "$(post /logout -d "csrf=$TOKEN")" 302
check "/login available after logout" "$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" "$BASE/login")" 200

finish
