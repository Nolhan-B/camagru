#!/bin/sh
# Editor: upload, server-side composition, deletion and attacks (make up first).
# Usage: sh tests/editor.sh

. "$(dirname "$0")/lib.sh"

TMP=$(mktemp -d)
trap 'rm -rf "$JAR" "$TMP"' EXIT

# Generate an image with GD: gd WIDTH HEIGHT FUNCTION > file
gd() {
    docker compose exec -T php php -d memory_limit=512M -r "\$i = imagecreatetruecolor($1, $2); imagefill(\$i, 0, 0, imagecolorallocate(\$i, 0, 0, 255)); $3(\$i);"
}
# "r,g,b" of a pixel of a published image: pixel UUID X Y
pixel() {
    docker compose exec -T php php -r "\$i = imagecreatefrompng('data/uploads/$1.png'); \$c = imagecolorsforindex(\$i, imagecolorat(\$i, $2, $3)); echo \$c['red'], ',', \$c['green'], ',', \$c['blue'];"
}
count() {
    sql "SELECT COUNT(*) FROM images i JOIN users u ON u.id = i.user_id WHERE u.username = '$USER'" | tr -d '[:space:]'
}
files() {
    docker compose exec -T php sh -c 'ls data/uploads | wc -l' | tr -d '[:space:]'
}
last_image() {
    sql "SELECT i.uuid FROM images i JOIN users u ON u.id = i.user_id WHERE u.username = '$USER' ORDER BY i.id DESC LIMIT 1" | tr -d '[:space:]'
}
# Send a photo that must be refused: redirect, error message, nothing stored
refused() {
    label=$1
    shift
    before="$(count)/$(files)"
    check "$label -> 302" "$(post /editor -F "csrf=$TOKEN" "$@")" 302
    check "$label : message d'erreur" "$(curl -s -b "$JAR" -c "$JAR" "$BASE/editor" | grep -c 'alert-error flash')" 1
    check "$label : rien d'enregistré" "$(count)/$(files)" "$before"
}

gd 800 600 imagejpeg > "$TMP/ok.jpg"
gd 600 1200 imagepng > "$TMP/portrait.png"
gd 4000 3000 imagejpeg > "$TMP/12mp.jpg"
gd 5000 5000 imagepng > "$TMP/bomb.png"
gd 50 50 imagegif > "$TMP/anim.gif"
echo '<?php system("id");' > "$TMP/shell.png"
head -c 60 "$TMP/portrait.png" > "$TMP/truncated.png"
: > "$TMP/empty.png"
head -c 6000000 /dev/zero > "$TMP/6mb.png"
{ cat "$TMP/ok.jpg"; echo '<?php system("id");'; } > "$TMP/polyglot.jpg"

echo "visiteur"
check "GET /editor -> 302" "$(status /editor)" 302
check "POST /editor -> 302" "$(post /editor -F overlay=cadre -F "photo=@$TMP/ok.jpg")" 302

create_verified_user other
OTHER=$USER
create_verified_user editor
login_as "$USER" "$PASS" > /dev/null
TOKEN=$(csrf /editor)

echo "publication"
check "bouton de capture désactivé au chargement" "$(curl -s -b "$JAR" "$BASE/editor" | grep -c 'id="editor-capture" disabled')" 1
check "sans CSRF -> 403" "$(post /editor -F overlay=cadre -F "photo=@$TMP/ok.jpg")" 403
for f in ok.jpg portrait.png 12mp.jpg polyglot.jpg; do
    before=$(count)
    check "$f -> 302" "$(post /editor -F "csrf=$TOKEN" -F overlay=cadre -F "photo=@$TMP/$f")" 302
    check "$f enregistrée" "$(count)" "$((before + 1))"
done
IMAGE=$(last_image)
check "fichier servi" "$(status "/uploads/$IMAGE.png")" 200
check "centre = photo" "$(pixel "$IMAGE" 400 300 | awk -F, '{print ($1 < 10 && $2 < 10 && $3 > 245) ? "bleu" : $0}')" bleu
check "bord = overlay" "$(pixel "$IMAGE" 400 30)" "138,90,43"
check "code PHP caché supprimé" "$(curl -s "$BASE/uploads/$IMAGE.png" | grep -ac 'system(')" 0

echo "photos et overlays refusés"
for f in shell.png truncated.png empty.png 6mb.png bomb.png anim.gif; do
    refused "$f" -F overlay=cadre -F "photo=@$TMP/$f"
done
refused "sans photo" -F overlay=cadre
refused "photo[] en tableau" -F overlay=cadre -F "photo[]=@$TMP/ok.jpg"
refused "sans overlay" -F "photo=@$TMP/ok.jpg"
refused "overlay ../../.env" -F overlay=../../.env -F "photo=@$TMP/ok.jpg"
refused "overlay[] en tableau" -F "overlay[]=cadre" -F "photo=@$TMP/ok.jpg"

echo "suppression"
THEIRS=$(seed_image "$OTHER")
check "image d'un autre -> 404" "$(post /image/delete -d "csrf=$TOKEN" -d "id=$THEIRS")" 404
check "image d'un autre toujours là" "$(status "/image?id=$THEIRS") $(status "/uploads/$THEIRS.png")" "200 200"
check "id invalide -> 404" "$(post /image/delete -d "csrf=$TOKEN" -d "id=../../.env")" 404
check "sans CSRF -> 403" "$(post /image/delete -d "id=$IMAGE")" 403
check "la sienne -> 302" "$(post /image/delete -d "csrf=$TOKEN" -d "id=$IMAGE")" 302
check "page et fichier supprimés" "$(status "/image?id=$IMAGE") $(status "/uploads/$IMAGE.png")" "404 404"

finish
