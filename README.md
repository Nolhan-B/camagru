# Camagru

Application web de partage de photos : on prend une photo à la webcam (ou on en importe une), on y superpose une image, et on la publie dans une galerie publique où les autres peuvent l'aimer et la commenter.

PHP 8.3 sans framework, MariaDB, Nginx, HTML/CSS/JavaScript natifs. Aucune dépendance externe.

## Lancer le projet

Prérequis : Docker avec Docker Compose 2.24 ou plus, et `make`.

```bash
cp .env.example .env    # puis changer les mots de passe
make
```

| Adresse | Contenu |
|---|---|
| http://localhost:8080 | le site |
| http://localhost:8025 | Mailpit, qui reçoit tous les emails envoyés par le site |

Les emails ne sortent pas de la machine : le lien de confirmation d'un compte se trouve dans Mailpit.

La webcam demande `localhost` ou HTTPS. Depuis un autre appareil, en HTTP, seul l'import de photo fonctionne.

| Commande | Effet |
|---|---|
| `make` | construit et lance les conteneurs |
| `make down` | arrête les conteneurs |
| `make logs` | affiche les logs |
| `make db` | ouvre une console SQL |
| `make reset` | **efface la base et les photos**, puis relance |
| `make fclean` | efface aussi l'image Docker construite |

`docker/db/init.sql` n'est exécuté que sur une base vide : après un changement de schéma, il faut un `make reset`.

## Fonctionnalités

- **Comptes** : inscription avec confirmation par email, connexion, déconnexion depuis toutes les pages, mot de passe oublié, modification du nom, de l'email et du mot de passe.
- **Galerie publique** : photos de la plus récente à la plus ancienne, 5 par page, likes et commentaires pour les utilisateurs connectés.
- **Notifications** : email à l'auteur quand sa photo est aimée ou commentée, désactivable dans le profil.
- **Éditeur** : webcam ou import, choix de l'image à superposer, miniatures de ses photos, suppression des siennes uniquement. L'image finale est composée par le serveur avec GD.

### Bonus

- Aperçu en direct de l'image superposée sur la webcam
- Scroll infini, avec les liens de pagination en solution de repli
- Publication, likes, commentaires et suppression en AJAX
- Partage sur Facebook, X et WhatsApp, avec balises Open Graph
- Limitation des tentatives de connexion

## Architecture

```
public/          seul dossier servi par Nginx
  index.php      point d'entrée unique et table des routes
  css/ js/       styles et JavaScript
  overlays/      images à superposer (PNG transparents, 800x600)
src/
  Controllers/   lisent la requête, choisissent la réponse
  Repositories/  toutes les requêtes SQL
  Models/        objets en lecture seule (User, Image, Comment)
  Validators/    règles de validation des formulaires
  ImageComposer.php  vérification, recadrage et superposition (GD)
  Mailer.php     emails
  Database.php   connexion PDO
  helpers.php    rendu des vues, CSRF, session, échappement
views/           HTML, sans logique métier
docker/          configuration de Nginx, PHP et MariaDB
tests/           tests de bout en bout (shell) et tests des validateurs
data/            base et photos, hors de git
```

Trajet d'une requête : Nginx sert directement les fichiers statiques et envoie le reste à `public/index.php`, qui appelle le contrôleur associé à la méthode et au chemin.

Les clés numériques restent internes à la base. Les URLs et les formulaires n'utilisent que des UUID.

## Sécurité

| Risque | Protection |
|---|---|
| Mots de passe | `password_hash()` (bcrypt), complexité vérifiée côté serveur |
| Injection SQL | requêtes préparées natives de PDO (`EMULATE_PREPARES` désactivé) |
| XSS | `ps()` (`htmlspecialchars`) dans les vues, `textContent` en JavaScript, Content-Security-Policy |
| CSRF | jeton de session vérifié sur chaque POST, cookie `SameSite=Lax` |
| Upload malveillant | type et dimensions vérifiés, image redessinée par GD, fichier d'origine jamais conservé, aucun PHP exécuté dans `/uploads/` |
| Accès aux données d'autrui | propriétaire vérifié dans la requête SQL de suppression |
| Vol ou fixation de session | cookie `HttpOnly`, identifiant régénéré à la connexion |
| Liens envoyés par email | jetons aléatoires à usage unique, seul leur hash est en base, 1 heure de validité pour la réinitialisation |
| Force brute | 5 échecs par compte et par IP, 30 par IP, sur 15 minutes |
| Clickjacking | `X-Frame-Options: DENY` et `frame-ancestors 'none'` |
| Secrets | dans `.env`, ignoré par git |

## Choix techniques

- **Formulaires refusés en 200** : Chrome écrit une erreur dans la console pour toute page 4xx, ce que le sujet interdit. Les pages inexistantes (404) et les jetons CSRF invalides (403) gardent leur code.
- **Logs de MariaDB désactivés** : le serveur écrit toujours des lignes au démarrage. Pour déboguer, commenter les trois lignes indiquées dans `docker-compose.yml`.
- **JavaScript ES5 et CSS sans variables** : le sujet demande Firefox 41 et Chrome 46. Les fonctions plus récentes sont détectées avant d'être utilisées.

## Tests

Les tests s'exécutent sur le site lancé et **créent des comptes et des photos** dans la base. `make reset` permet de repartir de zéro.

```bash
docker compose exec php php tests/validator_test.php
for t in auth_flow resend_verification password_reset profile gallery user_profile editor ajax rate_limit; do
    sh tests/$t.sh || break
done
```

Pour remplir la galerie avec des images générées :

```bash
docker compose exec php php tests/seed_images.php 12
```

## Limites connues

- Les liens de partage pointent vers `APP_URL`. Avec `localhost`, les réseaux sociaux ne peuvent pas afficher l'aperçu de la photo.
- La pagination utilise `OFFSET` : si une photo est supprimée pendant le défilement, un post peut être sauté jusqu'au rechargement.
