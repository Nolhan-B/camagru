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

echo "commentaire"
check "vide -> erreur" "$(json /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" -d content= | grep -c '"error":')" 1
check "publié" "$(json /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" -d content=bonjour | grep -c '"content":"bonjour".*"commentCount":1')" 1

echo "partage"
PAGE=$(curl -s "$BASE/image?id=$IMAGE")
check "3 réseaux" "$(echo "$PAGE" | grep -c 'target="_blank" rel="noopener noreferrer"')" 3
check "og:image absolue" "$(echo "$PAGE" | grep -c "og:image\" content=\"http.*/uploads/$IMAGE.png\"")" 1
check "Host falsifié ignoré" "$(curl -s -H 'Host: evil.example' "$BASE/image?id=$IMAGE" | grep -c evil.example)" 0

finish
