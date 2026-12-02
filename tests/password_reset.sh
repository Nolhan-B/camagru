#!/bin/sh
# End-to-end password reset flow against the running stack (make up first).
# Usage: sh tests/password_reset.sh

. "$(dirname "$0")/lib.sh"

NEW_PASS="NewPassword2"

create_verified_user reset

echo "link request"
check "page available -> 200" "$(status /forgot-password)" 200
TOKEN=$(csrf /forgot-password)
check "no CSRF -> 403" "$(post /forgot-password -d "email=$EMAIL")" 403
check "invalid email -> refused" "$(post /forgot-password -d "csrf=$TOKEN" -d "email=nope")" refused
check "array email -> refused, no crash" "$(post /forgot-password -d "csrf=$TOKEN" -d "email[]=x")" refused

BODY_KNOWN=$(curl -s -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "email=$EMAIL" "$BASE/forgot-password")
RESET_PATH=$(latest_mail_path /reset-password)
check "link received by email" "$(echo "$RESET_PATH" | grep -c "^/reset-password?token=")" 1
BODY_UNKNOWN=$(curl -s -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "email=nobody_$EMAIL" "$BASE/forgot-password")
check "same answer for known / unknown email" "$([ "$BODY_KNOWN" = "$BODY_UNKNOWN" ] && echo same)" same
check "no email sent for an unknown address" "$(latest_mail_path /reset-password)" "$RESET_PATH"
check "token stored hashed" "$(sql "SELECT COUNT(*) FROM users WHERE username = '$USER' AND reset_token = SHA2('${RESET_PATH#*token=}', 256)" | tr -d '[:space:]')" 1

echo "reset form"
check "invalid token -> refused" "$(status '/reset-password?token=nope')" refused
check "unknown token -> refused" "$(status "/reset-password?token=$(printf '%064d' 0)")" refused
check "valid link -> 200" "$(status "$RESET_PATH")" 200
TOKEN=$(csrf "$RESET_PATH")
RAW=${RESET_PATH#*token=}
check "no CSRF -> 403" "$(post /reset-password -d "token=$RAW" -d "password=$NEW_PASS" -d "password_confirm=$NEW_PASS")" 403
check "weak password -> refused" "$(post /reset-password -d "csrf=$TOKEN" -d "token=$RAW" -d "password=weak" -d "password_confirm=weak")" refused
check "different confirmation -> refused" "$(post /reset-password -d "csrf=$TOKEN" -d "token=$RAW" -d "password=$NEW_PASS" -d "password_confirm=Other1234")" refused
check "forged token in POST -> refused" "$(post /reset-password -d "csrf=$TOKEN" -d "token=$(printf '%064d' 0)" -d "password=$NEW_PASS" -d "password_confirm=$NEW_PASS")" refused
check "valid reset -> 200" "$(post /reset-password -d "csrf=$TOKEN" -d "token=$RAW" -d "password=$NEW_PASS" -d "password_confirm=$NEW_PASS")" 200
check "link already used -> refused" "$(status "$RESET_PATH")" refused

echo "login after reset"
TOKEN=$(csrf /login)
check "old password -> refused" "$(post /login -d "csrf=$TOKEN" -d "username=$USER" -d "password=$PASS")" refused
check "new password accepted -> 302" "$(post /login -d "csrf=$TOKEN" -d "username=$USER" -d "password=$NEW_PASS")" 302
TOKEN=$(csrf /)
post /logout -d "csrf=$TOKEN" > /dev/null

echo "expiration"
TOKEN=$(csrf /forgot-password)
post /forgot-password -d "csrf=$TOKEN" -d "email=$EMAIL" > /dev/null
RESET_PATH=$(latest_mail_path /reset-password)
check "fresh link -> 200" "$(status "$RESET_PATH")" 200
sql "UPDATE users SET reset_expires = NOW() - INTERVAL 1 SECOND WHERE username = '$USER'"
check "expired link -> refused" "$(status "$RESET_PATH")" refused
TOKEN=$(csrf /login)
check "expired link in POST -> refused" "$(post /reset-password -d "csrf=$TOKEN" -d "token=${RESET_PATH#*token=}" -d "password=Another3x" -d "password_confirm=Another3x")" refused

echo "a new request invalidates the old link"
TOKEN=$(csrf /forgot-password)
post /forgot-password -d "csrf=$TOKEN" -d "email=$EMAIL" > /dev/null
FIRST=$(latest_mail_path /reset-password)
post /forgot-password -d "csrf=$TOKEN" -d "email=$EMAIL" > /dev/null
SECOND=$(latest_mail_path /reset-password)
check "old link -> refused" "$(status "$FIRST")" refused
check "new link -> 200" "$(status "$SECOND")" 200

finish
