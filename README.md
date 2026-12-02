# Camagru

A photo-sharing web app: take a photo with your webcam (or upload one), put an overlay on it, and publish it to a public gallery where others can like and comment on it.

PHP 8.3 without a framework, MariaDB, Nginx, native HTML/CSS/JavaScript. No external dependencies.

## Getting started

Requirements: Docker with Docker Compose 2.24 or later, and `make`.

```bash
cp .env.example .env    # then change the passwords
make
```

| Address | Content |
|---|---|
| http://localhost:8080 | the site |
| http://localhost:8025 | Mailpit, which receives every email sent by the site |

Emails never leave the machine: the link that confirms an account is in Mailpit.

The webcam requires `localhost` or HTTPS. From another device over HTTP, only photo upload works.

| Command | Effect |
|---|---|
| `make` | builds and starts the containers |
| `make down` | stops the containers |
| `make logs` | shows the logs |
| `make db` | opens an SQL console |
| `make reset` | **deletes the database and the photos**, then restarts |
| `make fclean` | deletes the database, the photos and the built Docker image |

`docker/db/init.sql` only runs on an empty database: after a schema change, run `make reset`.

## Features

- **Accounts**: registration with email confirmation, login, logout from every page, forgotten password, and changes to the username, email and password.
- **Public gallery**: photos from newest to oldest, 5 per page, with likes and comments for logged-in users.
- **Notifications**: the author gets an email when their photo is liked or commented on. This can be turned off in the profile.
- **Editor**: webcam or upload, choice of overlay, thumbnails of your own photos, and deletion of your own photos only. The server composes the final image with GD.

### Bonuses

- Live preview of the overlay on the webcam
- Infinite scroll, with pagination links as a fallback
- Publishing, likes, comments and deletion over AJAX
- Sharing on Facebook, X and WhatsApp, with Open Graph tags
- Login rate limiting

## Architecture

```
public/          the only folder served by Nginx
  index.php      single entry point and route table
  css/ js/       styles and JavaScript
  overlays/      overlays (transparent PNGs, 800x600)
src/
  Controllers/   read the request, choose the response
  Repositories/  SQL queries
  Models/        read-only objects (User, Image, Comment)
  Validators/    form validation rules
  ImageComposer.php  checks, cropping and overlay (GD)
  Mailer.php     emails
  Database.php   PDO connection
  helpers.php    view rendering, CSRF, session, escaping
views/           HTML, no business logic
docker/          Nginx, PHP and MariaDB configuration
tests/           end-to-end tests (shell) and validator tests
data/            database and photos, not tracked by git
```

Path of a request: Nginx serves static files directly and sends everything else to `public/index.php`, which calls the controller registered for that method and path.

Numeric keys stay inside the database. URLs and forms only use UUIDs.

## Security

| Risk | Protection |
|---|---|
| Passwords | `password_hash()` (bcrypt), complexity checked on the server |
| SQL injection | native PDO prepared statements (`EMULATE_PREPARES` disabled) |
| XSS | `ps()` (`htmlspecialchars`) in views, `textContent` in JavaScript, Content-Security-Policy |
| CSRF | session token checked on every POST, `SameSite=Lax` cookie |
| Malicious upload | type and dimensions checked, image redrawn by GD, original file never kept, no PHP executed in `/uploads/` |
| Access to other users' data | owner checked in the SQL delete query |
| Session theft or fixation | `HttpOnly` cookie, session id regenerated at login |
| Links sent by email | random single-use tokens, only their hash is stored, reset links valid for 1 hour |
| Brute force | 5 failures per account and IP, 30 per IP, over 15 minutes |
| Clickjacking | `X-Frame-Options: DENY` and `frame-ancestors 'none'` |
| Secrets | in `.env`, ignored by git |

## Technical choices

- **Refused forms answer 200**: Chrome logs a console error for every 4xx page, which the subject forbids. Missing pages (404) and invalid CSRF tokens (403) keep their status.
- **MariaDB logs disabled**: the server always writes lines at startup. To debug it, comment out the three lines indicated in `docker-compose.yml`.
- **ES5 JavaScript and CSS without variables**: the subject requires Firefox 41 and Chrome 46. Newer features are detected before use.

## Tests

The tests run against the running site and **create accounts and photos** in the database. Use `make reset` to start from scratch.

```bash
docker compose exec php php tests/validator_test.php
for t in auth_flow resend_verification password_reset profile gallery user_profile editor ajax rate_limit; do
    sh tests/$t.sh || break
done
```

To fill the gallery with generated images:

```bash
docker compose exec php php tests/seed_images.php 12
```

## Known limitations

- Share links point to `APP_URL`. With `localhost`, social networks cannot show a preview of the photo.
- Pagination uses `OFFSET`: if a photo is deleted while someone is scrolling, a post may be skipped until the page is reloaded.
