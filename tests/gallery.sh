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

echo "public gallery"
check "GET / -> 200" "$(status /)" 200
check "image listed only once" "$(curl -s "$BASE/" | grep -c "href=\"/image?id=$IMAGE\" class=\"post-image\"")" 1
TOTAL=$(sql 'SELECT COUNT(*) FROM images' | tr -d '[:space:]')
PER_PAGE=5
PAGES=$(( (TOTAL + PER_PAGE - 1) / PER_PAGE ))
check "5 posts max per page" "$(curl -s "$BASE/" | grep -c '<article class="post" id="post-')" "$([ "$TOTAL" -lt $PER_PAGE ] && echo "$TOTAL" || echo $PER_PAGE)"
FIRST=$(curl -s "$BASE/" | grep -o '/image?id=[0-9a-f-]*' | head -n 1)
check "newest first" "$FIRST" "/image?id=$IMAGE"
check "file served" "$(status "/uploads/$IMAGE.png")" 200

echo "pagination"
check "last page -> 200" "$(status "/?page=$PAGES")" 200
check "page after the last -> 404" "$(status "/?page=$((PAGES + 1))")" 404
for bad in 0 -1 abc 2.5 %201 99999999999999999999; do
    check "page=$bad -> 404" "$(status "/?page=$bad")" 404
done
LAST_COUNT=$(curl -s "$BASE/?page=$PAGES" | grep -c '<article class="post" id="post-')
check "posts on the last page" "$LAST_COUNT" "$((TOTAL - (PAGES - 1) * PER_PAGE))"

echo "image page"
check "existing image -> 200" "$(status "/image?id=$IMAGE")" 200
check "invalid id -> 404" "$(status '/image?id=nope')" 404
check "missing id -> 404" "$(status /image)" 404
check "array id -> 404" "$(status '/image?id[]=x')" 404
check "unknown uuid -> 404" "$(status '/image?id=00000000-0000-4000-8000-000000000000')" 404
check "SQL injection -> 404" "$(status "/image?id=%27%20OR%201%3D1%20--")" 404
check "visitor: no like button" "$(image_page | grep -c 'action="/image/like"')" 0
check "visitor: no comment form" "$(image_page | grep -c 'action="/image/comment"')" 0
check "visitor: like -> 302 login" "$(post /image/like -d "id=$IMAGE")" 302
check "visitor: comment -> 302 login" "$(post /image/comment -d "id=$IMAGE" -d "content=hey")" 302
check "no like stored" "$(likes)" 0

echo "likes"
login_as "$USER" "$PASS" > /dev/null
TOKEN=$(csrf "/image?id=$IMAGE")
check "no CSRF -> 403" "$(post /image/like -d "id=$IMAGE")" 403
check "unknown image -> 404" "$(post /image/like -d "csrf=$TOKEN" -d "id=00000000-0000-4000-8000-000000000000")" 404
check "like -> 302" "$(post /image/like -d "csrf=$TOKEN" -d "id=$IMAGE")" 302
check "1 like in database" "$(likes)" 1
check "'Liked' button" "$(image_page | grep -c 'aria-pressed="true"')" 1
check "counter in the gallery" "$(curl -s "$BASE/" | tr -d '\n' | grep -o "id=$IMAGE.*" | grep -o '♥ [0-9]*' | head -n 1)" "♥ 1"
check "second click -> 302" "$(post /image/like -d "csrf=$TOKEN" -d "id=$IMAGE")" 302
check "like removed" "$(likes)" 0

echo "comments"
check "no CSRF -> 403" "$(post /image/comment -d "id=$IMAGE" -d "content=hey")" 403
check "empty -> refused" "$(post /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" -d "content=")" refused
check "only spaces -> refused" "$(post /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" --data-urlencode "content=   ")" refused
check "array -> refused" "$(post /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" -d "content[]=x")" refused
check "1001 characters -> refused" "$(post /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" -d "content=$(printf 'a%.0s' $(seq 1 1001))")" refused
check "no comment stored" "$(comments)" 0

MAILS=$(mail_count)
XSS='<script>alert(1)</script>'
check "valid -> 302" "$(post /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" --data-urlencode "content=$XSS")" 302
check "comment stored" "$(comments)" 1
check "HTML escaped" "$(image_page | grep -c '&lt;script&gt;alert(1)&lt;/script&gt;')" 1
check "no script tag injected" "$(image_page | grep -c "$XSS")" 0
check "1000 accented characters -> 302" "$(post /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" --data-urlencode "content=$(printf 'é%.0s' $(seq 1 1000))")" 302

echo "notifications"
check "author notified" "$(mail_count)" $((MAILS + 2))
LATEST=$(curl -s "$MAILPIT/api/v1/message/latest")
check "email sent to the author" "$(echo "$LATEST" | grep -c "\"Address\":\"$AUTHOR_EMAIL\"")" 1
check "email names the commenter" "$(echo "$LATEST" | grep -c "$USER commented on")" 1
check "email contains the link" "$(echo "$LATEST" | grep -c "/image?id=$IMAGE")" 1

sql "UPDATE users SET notify_comments = FALSE WHERE username = '$AUTHOR'"
MAILS=$(mail_count)
post /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" -d "content=again" > /dev/null
check "notifications disabled: no email" "$(mail_count)" "$MAILS"

TOKEN=$(csrf /)
post /logout -d "csrf=$TOKEN" > /dev/null
sql "UPDATE users SET notify_comments = TRUE WHERE username = '$AUTHOR'"
login_as "$AUTHOR" "$PASS" > /dev/null
TOKEN=$(csrf "/image?id=$IMAGE")
MAILS=$(mail_count)
post /image/comment -d "csrf=$TOKEN" -d "id=$IMAGE" -d "content=thanks" > /dev/null
check "comment on own photo: no email" "$(mail_count)" "$MAILS"
check "4 comments in total" "$(comments)" 4

echo "feed: like and comments from the gallery"
FEED_IMAGE=$(seed_image "$AUTHOR")
# The post <article> of FEED_IMAGE on one line, up to the next post
feed_post() {
    curl -s -b "$JAR" -c "$JAR" "$BASE/" | tr -d '\n' | sed 's/<article/\n<article/g' | grep "id=\"post-$FEED_IMAGE\""
}
feed_comments() {
    sql "SELECT COUNT(*) FROM comments c JOIN images i ON i.id = c.image_id WHERE i.uuid = '$FEED_IMAGE'" | tr -d '[:space:]'
}
check "logged in: like button in the post" "$(feed_post | grep -c 'action="/image/like"')" 1
check "logged in: comment form in the post" "$(feed_post | grep -c 'action="/image/comment"')" 1
check "no comments: no 'view all' link" "$(feed_post | grep -c 'post-more')" 0
LIKE_REDIRECT=$(curl -s -o /dev/null -w '%{redirect_url}' -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "id=$FEED_IMAGE" -d from=feed "$BASE/image/like")
check "like from the feed -> back to the post" "${LIKE_REDIRECT#"$BASE"}" "/#post-$FEED_IMAGE"
PAGE_REDIRECT=$(curl -s -o /dev/null -w '%{redirect_url}' -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "id=$FEED_IMAGE" -d from=feed -d page=3 "$BASE/image/like")
check "like from page 3 -> back to page 3" "${PAGE_REDIRECT#"$BASE"}" "/?page=3#post-$FEED_IMAGE"
BAD_PAGE_REDIRECT=$(curl -s -o /dev/null -w '%{redirect_url}' -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "id=$FEED_IMAGE" -d from=feed --data-urlencode "page=2#x?evil" "$BASE/image/like")
check "invalid page -> back to page 1" "${BAD_PAGE_REDIRECT#"$BASE"}" "/#post-$FEED_IMAGE"
check "like visible in the feed" "$(feed_post | grep -c 'post-like is-liked')" 1
check "unknown from -> image page" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "id=$FEED_IMAGE" -d from=https://evil.example "$BASE/image/like" | sed "s#^$BASE##")" "/image?id=$FEED_IMAGE"

COMMENT_REDIRECT=$(curl -s -o /dev/null -w '%{redirect_url}' -b "$JAR" -c "$JAR" -d "csrf=$TOKEN" -d "id=$FEED_IMAGE" -d from=feed -d "content=first" "$BASE/image/comment")
check "comment from the feed -> back to the post" "${COMMENT_REDIRECT#"$BASE"}" "/#post-$FEED_IMAGE"
for text in second third; do
    post /image/comment -d "csrf=$TOKEN" -d "id=$FEED_IMAGE" -d from=feed -d "content=$text" > /dev/null
done
post /image/comment -d "csrf=$TOKEN" -d "id=$FEED_IMAGE" -d from=feed --data-urlencode "content=<img src=x onerror=alert(1)>" > /dev/null
check "4 comments in database" "$(feed_comments)" 4
POST=$(feed_post)
check "2 comments shown" "$(echo "$POST" | grep -o 'class="post-comment-content"' | wc -l | tr -d ' ')" 2
check "the newest ones" "$(echo "$POST" | grep -c 'third')" 1
check "the oldest hidden" "$(echo "$POST" | grep -c 'first')" 0
check "chronological order" "$(echo "$POST" | grep -o 'third\|&lt;img' | tr '\n' ' ')" "third &lt;img "
check "HTML escaped in the feed" "$(echo "$POST" | grep -c '<img src=x')" 0
check "'View all 4 comments' link" "$(echo "$POST" | grep -o "href=\"/image?id=$FEED_IMAGE#comments\" class=\"post-more\">View all 4 comments")" "href=\"/image?id=$FEED_IMAGE#comments\" class=\"post-more\">View all 4 comments"
check "invalid comment from the feed -> refused" "$(post /image/comment -d "csrf=$TOKEN" -d "id=$FEED_IMAGE" -d from=feed -d "content=")" refused

TOKEN=$(csrf /)
post /logout -d "csrf=$TOKEN" > /dev/null
check "visitor: no like button in the feed" "$(feed_post | grep -c 'action="/image/like"')" 0
check "visitor: no form in the feed" "$(feed_post | grep -c 'action="/image/comment"')" 0
check "visitor: comments visible" "$(feed_post | grep -o 'class="post-comment-content"' | wc -l | tr -d ' ')" 2

finish
