DC = docker compose

all: up

up: .env
	$(DC) up -d --build

down:
	$(DC) down

re: down up

logs:
	$(DC) logs -f

ps:
	$(DC) ps

db:
	$(DC) exec db sh -c 'mariadb -u"$$MARIADB_USER" -p"$$MARIADB_PASSWORD" "$$MARIADB_DATABASE"'

clean: down
	$(DC) run --rm --no-deps --entrypoint sh -v "$(CURDIR)/data:/data" db -c 'rm -rf /data/db /data/uploads'

fclean: clean
	$(DC) down --rmi local --volumes

reset: clean up

.env:
	@echo ".env manquant : cp .env.example .env puis remplis les mots de passe" && exit 1

.PHONY: all up down re logs ps db clean fclean reset
