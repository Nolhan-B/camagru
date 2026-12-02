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

echo "access"
check "existing profile -> 200" "$(status "/users?id=$UUID")" 200
check "invalid id -> 404" "$(status '/users?id=nope')" 404
check "missing id -> 404" "$(status /users)" 404
check "array id -> 404" "$(status '/users?id[]=x')" 404
check "unknown uuid -> 404" "$(status '/users?id=00000000-0000-4000-8000-000000000000')" 404

echo "content"
PAGE=$(page "$UUID")
check "username shown" "$(echo "$PAGE" | grep -c "<h1>$USER</h1>")" 1
check "email never shown" "$(echo "$PAGE" | grep -c "$EMAIL")" 0
check "their photo listed" "$(echo "$PAGE" | grep -c "/image?id=$IMAGE")" 1
check "no photos from others" "$(echo "$PAGE" | grep -c "/image?id=$OTHER_IMAGE")" 0
check "visitor: no Settings button" "$(echo "$PAGE" | grep -c 'href="/profile"')" 0
check "link from the gallery" "$(curl -s "$BASE/" | grep -c "/users?id=$UUID")" 1

echo "comments"
login_as "$USER" "$PASS" > /dev/null
TOKEN=$(csrf "/image?id=$OTHER_IMAGE")
post /image/comment -d "csrf=$TOKEN" -d "id=$OTHER_IMAGE" --data-urlencode "content=<b>top</b>" > /dev/null
PAGE=$(page "$UUID")
check "comment listed" "$(echo "$PAGE" | grep -c '&lt;b&gt;top&lt;/b&gt;')" 1
check "thumbnail of the commented post" "$(echo "$PAGE" | grep -c "src=\"/uploads/$OTHER_IMAGE.png\"")" 1
check "link to the commented post" "$(echo "$PAGE" | grep -c "href=\"/image?id=$OTHER_IMAGE\"")" 1

echo "my profile"
check "Settings button" "$(echo "$PAGE" | grep -c 'href="/profile" class="btn')" 1
OTHER_UUID=$(sql "SELECT uuid FROM users WHERE username = '$OTHER'" | tr -d '[:space:]')
check "no Settings button on another profile" "$(page "$OTHER_UUID" | grep -c 'href="/profile" class="btn')" 0

finish
