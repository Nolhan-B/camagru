#!/bin/sh
# End-to-end profile settings against the running stack (make up first).
# Usage: sh tests/profile.sh

. "$(dirname "$0")/lib.sh"

create_verified_user other
OTHER_USER=$USER
OTHER_EMAIL=$EMAIL
create_verified_user profile

echo "access"
check "GET /profile logged out -> 302" "$(status /profile)" 302
check "redirects to /login" "$(curl -s -o /dev/null -w '%{redirect_url}' "$BASE/profile" | sed 's#.*/login#/login#')" /login
check "polite message on /login" "$(curl -s -L -b "$JAR" -c "$JAR" "$BASE/profile" | grep -c 'Log in to access this page.')" 1
check "POST logged out -> 302" "$(curl -s -o /dev/null -w '%{http_code}' -d 'username=x' "$BASE/profile/username")" 302
check "login -> 302" "$(login_as "$USER" "$PASS")" 302
PAGE=$(curl -s -b "$JAR" -c "$JAR" "$BASE/profile")
check "GET /profile logged in" "$(echo "$PAGE" | grep -c '<h1>My profile</h1>')" 1
UUID=$(user_field uuid)
check "public profile button" "$(echo "$PAGE" | grep -c "href=\"/users?id=$UUID\"")" 1
TOKEN=$(csrf /profile)

echo "username"
check "no CSRF -> 403" "$(post /profile/username -d "username=x_$USER")" 403
check "invalid -> refused" "$(post /profile/username -d "csrf=$TOKEN" -d "username=a b")" refused
check "array -> refused" "$(post /profile/username -d "csrf=$TOKEN" -d "username[]=x")" refused
check "already taken -> refused" "$(post /profile/username -d "csrf=$TOKEN" -d "username=$OTHER_USER")" refused
check "unchanged -> 302" "$(post /profile/username -d "csrf=$TOKEN" -d "username=$USER")" 302
NEW_USER="n$USER"
check "valid -> 302" "$(post /profile/username -d "csrf=$TOKEN" -d "username=$NEW_USER")" 302
check "flash message shown" "$(curl -s -b "$JAR" -c "$JAR" "$BASE/profile" | grep -c 'Username updated.')" 1
check "flash shown only once" "$(curl -s -b "$JAR" -c "$JAR" "$BASE/profile" | grep -c 'Username updated.')" 0
USER=$NEW_USER

echo "email"
NEW_EMAIL="new_$EMAIL"
check "invalid -> refused" "$(post /profile/email -d "csrf=$TOKEN" -d "email=nope" -d "current_password=$PASS")" refused
check "wrong password -> refused" "$(post /profile/email -d "csrf=$TOKEN" -d "email=$NEW_EMAIL" -d "current_password=Wrong1234")" refused
check "current address -> refused" "$(post /profile/email -d "csrf=$TOKEN" -d "email=$EMAIL" -d "current_password=$PASS")" refused
check "already in use -> refused" "$(post /profile/email -d "csrf=$TOKEN" -d "email=$OTHER_EMAIL" -d "current_password=$PASS")" refused
check "valid -> 302" "$(post /profile/email -d "csrf=$TOKEN" -d "email=$NEW_EMAIL" -d "current_password=$PASS")" 302
check "current email unchanged before confirmation" "$(user_field email)" "$EMAIL"
check "pending address stored" "$(user_field pending_email)" "$NEW_EMAIL"
check "email sent to the new address" "$(curl -s "$MAILPIT/api/v1/message/latest" | grep -c "\"Address\":\"$NEW_EMAIL\"")" 1
VERIFY=$(latest_mail_path /verify)
check "confirmation link -> 200" "$(status "$VERIFY")" 200
check "email replaced" "$(user_field email)" "$NEW_EMAIL"
check "no pending address left" "$(user_field pending_email)" NULL
check "link already used -> refused" "$(status "$VERIFY")" refused
EMAIL=$NEW_EMAIL

echo "email taken between request and confirmation"
RACE_EMAIL="race_$EMAIL"
post /profile/email -d "csrf=$TOKEN" -d "email=$RACE_EMAIL" -d "current_password=$PASS" > /dev/null
VERIFY=$(latest_mail_path /verify)
sql "UPDATE users SET email = '$RACE_EMAIL' WHERE username = '$OTHER_USER'"
check "confirmation -> refused" "$(status "$VERIFY")" refused
check "email kept" "$(user_field email)" "$EMAIL"

echo "password"
NEW_PASS="NewPassword2"
check "wrong current password -> refused" "$(post /profile/password -d "csrf=$TOKEN" -d "current_password=Wrong1234" -d "password=$NEW_PASS" -d "password_confirm=$NEW_PASS")" refused
check "weak -> refused" "$(post /profile/password -d "csrf=$TOKEN" -d "current_password=$PASS" -d "password=weak" -d "password_confirm=weak")" refused
check "different confirmation -> refused" "$(post /profile/password -d "csrf=$TOKEN" -d "current_password=$PASS" -d "password=$NEW_PASS" -d "password_confirm=Other1234")" refused
sql "UPDATE users SET reset_token = REPEAT('a', 64), reset_expires = NOW() + INTERVAL 1 HOUR WHERE username = '$USER'"
SESSION_BEFORE=$(grep PHPSESSID "$JAR" | awk '{print $7}')
check "valid -> 302" "$(post /profile/password -d "csrf=$TOKEN" -d "current_password=$PASS" -d "password=$NEW_PASS" -d "password_confirm=$NEW_PASS")" 302
SESSION_AFTER=$(grep PHPSESSID "$JAR" | awk '{print $7}')
check "session id regenerated" "$([ "$SESSION_BEFORE" != "$SESSION_AFTER" ] && echo yes)" yes
check "pending reset link invalidated" "$(user_field reset_token)" NULL
check "still logged in" "$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" "$BASE/profile")" 200
TOKEN=$(csrf /profile)
post /logout -d "csrf=$TOKEN" > /dev/null
check "old password refused" "$(login_as "$USER" "$PASS")" refused
check "new password accepted" "$(login_as "$USER" "$NEW_PASS")" 302
TOKEN=$(csrf /profile)

echo "notifications"
check "enabled by default" "$(user_field notify_comments)" 1
check "uncheck -> 302" "$(post /profile/notifications -d "csrf=$TOKEN")" 302
check "disabled in database" "$(user_field notify_comments)" 0
check "checkbox shown unchecked" "$(curl -s -b "$JAR" -c "$JAR" "$BASE/profile" | tr -d '\n' | grep -c 'value="1"[[:space:]]*checked')" 0
check "check -> 302" "$(post /profile/notifications -d "csrf=$TOKEN" -d "notify_comments=1")" 302
check "enabled in database" "$(user_field notify_comments)" 1
check "checkbox shown checked" "$(curl -s -b "$JAR" -c "$JAR" "$BASE/profile" | tr -d '\n' | grep -c 'value="1"[[:space:]]*checked')" 1

echo "account deleted during the session"
sql "DELETE FROM users WHERE username = '$USER'"
check "GET /profile -> 302" "$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" "$BASE/profile")" 302

finish
