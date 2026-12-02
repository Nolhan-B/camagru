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

echo "visiteur"
check "like -> redirection vers /login" "$(json /image/like -d "csrf=$TOKEN" -d "id=$IMAGE")" '{"redirect":"\/login"}'
check "lien de connexion dans le fil" "$(curl -s "$BASE/" | grep -c 'class="post-login"')" 5

login_as "$USER" "$PASS" > /dev/null
TOKEN=$(csrf "/image?id=$IMAGE")

echo "like"
check "aimer" "$(json /image/like -d "csrf=$TOKEN" -d "id=$IMAGE")" '{"liked":true,"likeCount":1}'
check "ne plus aimer" "$(json /image/like -d "csrf=$TOKEN" -d "id=$IMAGE")" '{"liked":false,"likeCount":0}'
check "sans CSRF -> 403" "$(post /image/like -H 'Accept: application/json' -d "id=$IMAGE")" 403
check "image inconnue -> 404" "$(post /image/like -H 'Accept: application/json' -d "csrf=$TOKEN" -d id=nope)" 404

echo "mail de j'aime"
check "sa propre photo : pas de mail" "$(curl -s "$MAILPIT/api/v1/search?query=to:$EMAIL" | grep -c 'aime sur ta photo')" 0
like_mails() {
    curl -s "$MAILPIT/api/v1/search?query=to:$AUTHOR_EMAIL" | grep -o '"Subject":"Nouveau j[^"]*"' | wc -l | tr -d ' '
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
check "photo d'un autre : un mail" "$(like_mails)" 1
json /image/like -d "csrf=$TOKEN" -d "id=$THEIRS" > /dev/null
check "j'aime retiré : pas de mail" "$(like_mails)" 1
json /image/like -d "csrf=$TOKEN" -d "id=$THEIRS" > /dev/null
check "j'aime remis : pas de second mail" "$(like_mails)" 1
sql "UPDATE users SET notify_comments = 0 WHERE username = '$AUTHOR'"
MUTED=$(seed_image "$AUTHOR")
json /image/like -d "csrf=$TOKEN" -d "id=$MUTED" > /dev/null
check "notifications désactivées : pas de mail" "$(like_mails)" 1
USER=$ME

echo "commentaire"
check "vide -> erreur" "$(json /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" -d content= | grep -c '"error":')" 1
check "publié" "$(json /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" -d content=bonjour | grep -c '"content":"bonjour".*"commentCount":1')" 1

echo "partage"
PAGE=$(curl -s "$BASE/image?id=$IMAGE")
check "3 réseaux" "$(echo "$PAGE" | grep -c 'target="_blank" rel="noopener noreferrer"')" 3
check "og:image absolue" "$(echo "$PAGE" | grep -c "og:image\" content=\"http.*/uploads/$IMAGE.png\"")" 1
check "Host falsifié ignoré" "$(curl -s -H 'Host: evil.example' "$BASE/image?id=$IMAGE" | grep -c evil.example)" 0

finish
