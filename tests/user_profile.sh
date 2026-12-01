#!/bin/sh
# End-to-end public profile /users?id=uuid (make up first).
# Usage: sh tests/user_profile.sh

. "$(dirname "$0")/lib.sh"

create_verified_user other
OTHER=$USER
OTHER_IMAGE=$(seed_image "$OTHER")
create_verified_user public
UUID=$(user_field uuid)
IMAGE=$(seed_image "$USER")

page() {
    curl -s -b "$JAR" -c "$JAR" "$BASE/users?id=$1"
}

echo "accès"
check "profil existant -> 200" "$(status "/users?id=$UUID")" 200
check "id invalide -> 404" "$(status '/users?id=nope')" 404
check "id manquant -> 404" "$(status /users)" 404
check "id en tableau -> 404" "$(status '/users?id[]=x')" 404
check "uuid inconnu -> 404" "$(status '/users?id=00000000-0000-4000-8000-000000000000')" 404

echo "contenu"
PAGE=$(page "$UUID")
check "pseudo affiché" "$(echo "$PAGE" | grep -c "<h1>$USER</h1>")" 1
check "email jamais affiché" "$(echo "$PAGE" | grep -c "$EMAIL")" 0
check "sa photo listée" "$(echo "$PAGE" | grep -c "/image?id=$IMAGE")" 1
check "pas les photos des autres" "$(echo "$PAGE" | grep -c "/image?id=$OTHER_IMAGE")" 0
check "visiteur : pas de bouton Paramètres" "$(echo "$PAGE" | grep -c 'href="/profile"')" 0
check "lien depuis la galerie" "$(curl -s "$BASE/" | grep -c "/users?id=$UUID")" 1

echo "commentaires"
login_as "$USER" "$PASS" > /dev/null
TOKEN=$(csrf "/image?id=$OTHER_IMAGE")
post /image/comment -d "csrf=$TOKEN" -d "id=$OTHER_IMAGE" --data-urlencode "content=<b>top</b>" > /dev/null
PAGE=$(page "$UUID")
check "commentaire listé" "$(echo "$PAGE" | grep -c '&lt;b&gt;top&lt;/b&gt;')" 1
check "miniature du post commenté" "$(echo "$PAGE" | grep -c "src=\"/uploads/$OTHER_IMAGE.png\"")" 1
check "lien vers le post commenté" "$(echo "$PAGE" | grep -c "href=\"/image?id=$OTHER_IMAGE\"")" 1

echo "mon profil"
check "bouton Paramètres" "$(echo "$PAGE" | grep -c 'href="/profile" class="btn')" 1
OTHER_UUID=$(sql "SELECT uuid FROM users WHERE username = '$OTHER'" | tr -d '[:space:]')
check "pas de bouton Paramètres chez un autre" "$(page "$OTHER_UUID" | grep -c 'href="/profile" class="btn')" 0

finish
