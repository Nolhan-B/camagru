# Shared helpers for the end-to-end shell tests (sourced, not executed).

BASE=${BASE:-http://localhost:8080}
MAILPIT=${MAILPIT:-http://localhost:8025}
JAR=$(mktemp)
trap 'rm -f "$JAR"' EXIT
FAILURES=0

check() {
    if [ "$2" = "$3" ]; then
        echo "  ok   $1"
    else
        echo "  FAIL $1 (attendu $3, obtenu $2)"
        FAILURES=$((FAILURES + 1))
    fi
}

# GET a page and extract the CSRF token from the form
csrf() {
    curl -s -b "$JAR" -c "$JAR" "$BASE$1" | sed -n 's/.*name="csrf" value="\([a-f0-9]*\)".*/\1/p' | head -n 1
}

# Reads "page + status on the last line", prints the status, or "refus" for a
# 200 page showing an error (refused forms answer 200, see AuthController)
result() {
    page=$(cat)
    code=$(printf '%s' "$page" | tail -n 1)
    if [ "$code" = 200 ] && printf '%s' "$page" | grep -qE 'field-error|alert-error|<h1>(Lien invalide|Adresse déjà utilisée)'; then
        echo refus
    else
        echo "$code"
    fi
}

# POST a form, print its result
post() {
    path=$1
    shift
    curl -s -w '\n%{http_code}' -b "$JAR" -c "$JAR" "$@" "$BASE$path" | result
}

# GET a path without cookies, print its result
status() {
    curl -s -w '\n%{http_code}' "$BASE$1" | tr -d '\000' | result
}

# Extract the first link matching $1 (a path like /verify) from the latest email, as a path
latest_mail_path() {
    link=$(curl -s "$MAILPIT/api/v1/message/latest" | grep -o "http[^\" \\\\]*$1?token=[a-f0-9]*" | head -n 1)
    echo "${link#"$BASE"}"
}

# Run SQL against the test database
sql() {
    docker compose exec -T db sh -c 'mariadb -N -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' <<SQL
$1
SQL
}

# Register and verify a fresh account: sets USER, EMAIL, PASS
create_verified_user() {
    USER="${1:-test}_$(date +%s)_$$"
    EMAIL="$USER@example.com"
    PASS="Password1"
    token=$(csrf /register)
    post /register -d "csrf=$token" -d "username=$USER" -d "email=$EMAIL" \
        -d "password=$PASS" -d "password_confirm=$PASS" > /dev/null
    curl -s -o /dev/null "$BASE$(latest_mail_path /verify)"
}

# Log in with the cookie jar, print the HTTP status
login_as() {
    token=$(csrf /login)
    post /login -d "csrf=$token" -d "username=$1" --data-urlencode "password=$2"
}

# Single value from the users table for $USER
user_field() {
    sql "SELECT COALESCE($1, 'NULL') FROM users WHERE username = '$USER'" | tr -d '[:space:]'
}

# Number of emails in Mailpit
mail_count() {
    curl -s "$MAILPIT/api/v1/messages?limit=1" | grep -o '"total":[0-9]*' | cut -d: -f2
}

# Create one image for user $1, print its uuid
seed_image() {
    docker compose exec -T php php tests/seed_images.php 1 "$1" | head -n 1
}

finish() {
    echo
    if [ "$FAILURES" -eq 0 ]; then
        echo "Tous les tests passent."
    else
        echo "$FAILURES test(s) en échec."
        exit 1
    fi
}

# All tests share one IP: failed logins of previous runs must not add up
sql "DELETE FROM login_attempts"
