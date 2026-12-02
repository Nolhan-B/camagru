#!/bin/sh
# JSON answers of like/comment, and sharing (make up first). Usage: sh tests/ajax.sh

. "$(dirname "$0")/lib.sh"

json() {
    path=$1
    shift
    curl -s -b "$JAR" -c "$JAR" -H 'Accept: application/json' "$@" "$BASE$path"
}

create_verified_user ajax
IMAGE=$(seed_image "$USER")
TOKEN=$(csrf /login)

echo "visitor"
check "like -> redirect to /login" "$(json /image/like -d "csrf=$TOKEN" -d "id=$IMAGE")" '{"redirect":"\/login"}'
check "login link in the feed" "$(curl -s "$BASE/" | grep -c 'class="post-login"')" 5

login_as "$USER" "$PASS" > /dev/null
TOKEN=$(csrf "/image?id=$IMAGE")

echo "like"
check "like" "$(json /image/like -d "csrf=$TOKEN" -d "id=$IMAGE")" '{"liked":true,"likeCount":1}'
check "unlike" "$(json /image/like -d "csrf=$TOKEN" -d "id=$IMAGE")" '{"liked":false,"likeCount":0}'
check "no CSRF -> 403" "$(post /image/like -H 'Accept: application/json' -d "id=$IMAGE")" 403
check "unknown image -> 404" "$(post /image/like -H 'Accept: application/json' -d "csrf=$TOKEN" -d id=nope)" 404

echo "like email"
check "own photo: no email" "$(curl -s "$MAILPIT/api/v1/search?query=to:$EMAIL" | grep -c 'like on your photo')" 0
like_mails() {
    curl -s "$MAILPIT/api/v1/search?query=to:$AUTHOR_EMAIL" | grep -o '"Subject":"New like[^"]*"' | wc -l | tr -d ' '
}
ME=$USER
create_author() {
    # Separate cookie jar: creating an account needs to be logged out
    (JAR=$(mktemp); create_verified_user author; echo "$USER"; rm -f "$JAR")
}
AUTHOR=$(create_author)
AUTHOR_EMAIL="$AUTHOR@example.com"
THEIRS=$(seed_image "$AUTHOR")
json /image/like -d "csrf=$TOKEN" -d "id=$THEIRS" > /dev/null
check "someone else's photo: one email" "$(like_mails)" 1
json /image/like -d "csrf=$TOKEN" -d "id=$THEIRS" > /dev/null
check "like removed: no email" "$(like_mails)" 1
json /image/like -d "csrf=$TOKEN" -d "id=$THEIRS" > /dev/null
check "like again: no second email" "$(like_mails)" 1
sql "UPDATE users SET notify_comments = 0 WHERE username = '$AUTHOR'"
MUTED=$(seed_image "$AUTHOR")
json /image/like -d "csrf=$TOKEN" -d "id=$MUTED" > /dev/null
check "notifications disabled: no email" "$(like_mails)" 1
USER=$ME

echo "comment"
check "empty -> error" "$(json /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" -d content= | grep -c '"error":')" 1
check "posted" "$(json /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" -d content=hello | grep -c '"content":"hello".*"commentCount":1')" 1

echo "sharing"
PAGE=$(curl -s "$BASE/image?id=$IMAGE")
check "3 networks" "$(echo "$PAGE" | grep -c 'target="_blank" rel="noopener noreferrer"')" 3
check "absolute og:image" "$(echo "$PAGE" | grep -c "og:image\" content=\"http.*/uploads/$IMAGE.png\"")" 1
check "forged Host ignored" "$(curl -s -H 'Host: evil.example' "$BASE/image?id=$IMAGE" | grep -c evil.example)" 0

finish
