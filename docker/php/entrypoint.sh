#!/bin/sh
set -e
mkdir -p /var/www/data/uploads
chown www-data:www-data /var/www/data/uploads
exec docker-php-entrypoint "$@"
