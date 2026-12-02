#!/bin/sh
# End-to-end gallery, likes, comments and notifications (make up first).
# Usage: sh tests/gallery.sh

. "$(dirname "$0")/lib.sh"

create_verified_user author
AUTHOR=$USER
AUTHOR_EMAIL=$EMAIL
IMAGE=$(seed_image "$AUTHOR")
create_verified_user fan

image_page() {
    curl -s -b "$JAR" -c "$JAR" "$BASE/image?id=$IMAGE"
}
likes() {
    sql "SELECT COUNT(*) FROM likes l JOIN images i ON i.id = l.image_id WHERE i.uuid = '$IMAGE'" | tr -d '[:space:]'
}
comments() {
    sql "SELECT COUNT(*) FROM comments c JOIN images i ON i.id = c.image_id WHERE i.uuid = '$IMAGE'" | tr -d '[:space:]'
}

echo "galerie publique"
check "GET / -> 200" "$(status /)" 200
check "image listée une seule fois" "$(curl -s "$BASE/" | grep -c "href=\"/image?id=$IMAGE\" class=\"post-image\"")" 1
TOTAL=$(sql 'SELECT COUNT(*) FROM images' | tr -d '[:space:]')
PER_PAGE=5
PAGES=$(( (TOTAL + PER_PAGE - 1) / PER_PAGE ))
check "5 posts max par page" "$(curl -s "$BASE/" | grep -c '<article class="post" id="post-')" "$([ "$TOTAL" -lt $PER_PAGE ] && echo "$TOTAL" || echo $PER_PAGE)"
FIRST=$(curl -s "$BASE/" | grep -o '/image?id=[0-9a-f-]*' | head -n 1)
check "la plus récente en premier" "$FIRST" "/image?id=$IMAGE"
check "fichier servi" "$(status "/uploads/$IMAGE.png")" 200

echo "pagination"
check "dernière page -> 200" "$(status "/?page=$PAGES")" 200
check "page après la dernière -> 404" "$(status "/?page=$((PAGES + 1))")" 404
for bad in 0 -1 abc 2.5 %201 99999999999999999999; do
    check "page=$bad -> 404" "$(status "/?page=$bad")" 404
done
LAST_COUNT=$(curl -s "$BASE/?page=$PAGES" | grep -c '<article class="post" id="post-')
check "posts de la dernière page" "$LAST_COUNT" "$((TOTAL - (PAGES - 1) * PER_PAGE))"

echo "page image"
check "image existante -> 200" "$(status "/image?id=$IMAGE")" 200
check "id invalide -> 404" "$(status '/image?id=nope')" 404
check "id manquant -> 404" "$(status /image)" 404
check "id en tableau -> 404" "$(status '/image?id[]=x')" 404
check "uuid inconnu -> 404" "$(status '/image?id=00000000-0000-4000-8000-000000000000')" 404
check "injection SQL -> 404" "$(status "/image?id=%27%20OR%201%3D1%20--")" 404
check "visiteur : pas de bouton like" "$(image_page | grep -c 'action="/image/like"')" 0
check "visiteur : pas de formulaire de commentaire" "$(image_page | grep -c 'action="/image/comment"')" 0
check "visiteur : like -> 302 login" "$(post /image/like -d "id=$IMAGE")" 302
check "visiteur : commentaire -> 302 login" "$(post /image/comment -d "id=$IMAGE" -d "content=hey")" 302
check "aucun like enregistré" "$(likes)" 0

echo "likes"
login_as "$USER" "$PASS" > /dev/null
TOKEN=$(csrf "/image?id=$IMAGE")
check "sans CSRF -> 403" "$(post /image/like -d "id=$IMAGE")" 403
check "image inconnue -> 404" "$(post /image/like -d "csrf=$TOKEN" -d "id=00000000-0000-4000-8000-000000000000")" 404
check "like -> 302" "$(post /image/like -d "csrf=$TOKEN" -d "id=$IMAGE")" 302
check "1 like en base" "$(likes)" 1
check "bouton « Aimé »" "$(image_page | grep -c 'aria-pressed="true"')" 1
check "compteur dans la galerie" "$(curl -s "$BASE/" | tr -d '\n' | grep -o "id=$IMAGE.*" | grep -o '♥ [0-9]*' | head -n 1)" "♥ 1"
check "second clic -> 302" "$(post /image/like -d "csrf=$TOKEN" -d "id=$IMAGE")" 302
check "like retiré" "$(likes)" 0

echo "commentaires"
check "sans CSRF -> 403" "$(post /image/comment -d "id=$IMAGE" -d "content=hey")" 403
check "vide -> refus" "$(post /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" -d "content=")" refus
check "espaces seuls -> refus" "$(post /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" --data-urlencode "content=   ")" refus
check "en tableau -> refus" "$(post /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" -d "content[]=x")" refus
check "1001 caractères -> refus" "$(post /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" -d "content=$(printf 'a%.0s' $(seq 1 1001))")" refus
check "aucun commentaire enregistré" "$(comments)" 0

MAILS=$(mail_count)
XSS='<script>alert(1)</script>'
check "valide -> 302" "$(post /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" --data-urlencode "content=$XSS")" 302
check "commentaire enregistré" "$(comments)" 1
check "HTML échappé" "$(image_page | grep -c '&lt;script&gt;alert(1)&lt;/script&gt;')" 1
check "pas de balise script injectée" "$(image_page | grep -c "$XSS")" 0
check "1000 caractères accentués -> 302" "$(post /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" --data-urlencode "content=$(printf 'é%.0s' $(seq 1 1000))")" 302

echo "notifications"
check "auteur notifié" "$(mail_count)" $((MAILS + 2))
LATEST=$(curl -s "$MAILPIT/api/v1/message/latest")
check "mail envoyé à l'auteur" "$(echo "$LATEST" | grep -c "\"Address\":\"$AUTHOR_EMAIL\"")" 1
check "mail cite le commentateur" "$(echo "$LATEST" | grep -c "$USER a commenté")" 1
check "mail contient le lien" "$(echo "$LATEST" | grep -c "/image?id=$IMAGE")" 1

sql "UPDATE users SET notify_comments = FALSE WHERE username = '$AUTHOR'"
MAILS=$(mail_count)
post /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" -d "content=encore" > /dev/null
check "notifications désactivées : pas de mail" "$(mail_count)" "$MAILS"

TOKEN=$(csrf /)
post /logout -d "csrf=$TOKEN" > /dev/null
sql "UPDATE users SET notify_comments = TRUE WHERE username = '$AUTHOR'"
login_as "$AUTHOR" "$PASS" > /dev/null
TOKEN=$(csrf "/image?id=$IMAGE")
MAILS=$(mail_count)
post /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" -d "content=merci" > /dev/null
check "commentaire sur sa propre photo : pas de mail" "$(mail_count)" "$MAILS"
check "4 commentaires au total" "$(comments)" 4

echo "fil : like et commentaires depuis la galerie"
FEED_IMAGE=$(seed_image "$AUTHOR")
# The post <article> of FEED_IMAGE on one line, up to the next post
feed_post() {
    curl -s -b "$JAR" -c "$JAR" "$BASE/" | tr -d '\n' | sed 's/<article/\n<article/g' | grep "id=\"post-$FEED_IMAGE\""
}
feed_comments() {
    sql "SELECT COUNT(*) FROM comments c JOIN images i ON i.id = c.image_id WHERE i.uuid = '$FEED_IMAGE'" | tr -d '[:space:]'
}
check "connecté : bouton like dans le post" "$(feed_post | grep -c 'action="/image/like"')" 1
check "connecté : formulaire de commentaire dans le post" "$(feed_post | grep -c 'action="/image/comment"')" 1
check "aucun commentaire : pas de lien « voir »" "$(feed_post | grep -c 'post-more')" 0
LIKE_REDIRECT=$(curl -s -o /dev/null -w '%{redirect_url}' -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "id=$FEED_IMAGE" -d from=feed "$BASE/image/like")
check "like depuis le fil -> retour au post" "${LIKE_REDIRECT#"$BASE"}" "/#post-$FEED_IMAGE"
PAGE_REDIRECT=$(curl -s -o /dev/null -w '%{redirect_url}' -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "id=$FEED_IMAGE" -d from=feed -d page=3 "$BASE/image/like")
check "like depuis la page 3 -> retour page 3" "${PAGE_REDIRECT#"$BASE"}" "/?page=3#post-$FEED_IMAGE"
BAD_PAGE_REDIRECT=$(curl -s -o /dev/null -w '%{redirect_url}' -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "id=$FEED_IMAGE" -d from=feed --data-urlencode "page=2#x?evil" "$BASE/image/like")
check "page invalide -> retour page 1" "${BAD_PAGE_REDIRECT#"$BASE"}" "/#post-$FEED_IMAGE"
check "like visible dans le fil" "$(feed_post | grep -c 'post-like is-liked')" 1
check "from inconnu -> page image" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "id=$FEED_IMAGE" -d from=https://evil.example "$BASE/image/like" | sed "s#^$BASE##")" "/image?id=$FEED_IMAGE"

COMMENT_REDIRECT=$(curl -s -o /dev/null -w '%{redirect_url}' -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "id=$FEED_IMAGE" -d from=feed -d "content=premier" "$BASE/image/comment")
check "commentaire depuis le fil -> retour au post" "${COMMENT_REDIRECT#"$BASE"}" "/#post-$FEED_IMAGE"
for text in deuxieme troisieme; do
    post /image/comment -d "csrf=$TOKEN" -d "id=$FEED_IMAGE" -d from=feed -d "content=$text" > /dev/null
done
post /image/comment -d "csrf=$TOKEN" -d "id=$FEED_IMAGE" -d from=feed --data-urlencode "content=<img src=x onerror=alert(1)>" > /dev/null
check "4 commentaires en base" "$(feed_comments)" 4
POST=$(feed_post)
check "2 commentaires affichés" "$(echo "$POST" | grep -o 'class="post-comment-content"' | wc -l | tr -d ' ')" 2
check "les plus récents" "$(echo "$POST" | grep -c 'troisieme')" 1
check "le plus ancien masqué" "$(echo "$POST" | grep -c 'premier')" 0
check "ordre chronologique" "$(echo "$POST" | grep -o 'troisieme\|&lt;img' | tr '\n' ' ')" "troisieme &lt;img "
check "HTML échappé dans le fil" "$(echo "$POST" | grep -c '<img src=x')" 0
check "lien « Voir les 4 commentaires »" "$(echo "$POST" | grep -o "href=\"/image?id=$FEED_IMAGE#comments\" class=\"post-more\">Voir les 4 commentaires")" "href=\"/image?id=$FEED_IMAGE#comments\" class=\"post-more\">Voir les 4 commentaires"
check "commentaire invalide depuis le fil -> refus" "$(post /image/comment -d "csrf=$TOKEN" -d "id=$FEED_IMAGE" -d from=feed -d "content=")" refus

TOKEN=$(csrf /)
post /logout -d "csrf=$TOKEN" > /dev/null
check "visiteur : pas de bouton like dans le fil" "$(feed_post | grep -c 'action="/image/like"')" 0
check "visiteur : pas de formulaire dans le fil" "$(feed_post | grep -c 'action="/image/comment"')" 0
check "visiteur : commentaires visibles" "$(feed_post | grep -o 'class="post-comment-content"' | wc -l | tr -d ' ')" 2

finish
