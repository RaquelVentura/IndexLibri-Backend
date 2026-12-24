#!/bin/sh
set -e

if [ ! -f .env ]; then
  cp .env.example .env
  php artisan key:generate --force
fi

# Reinstala dependencias solo si cambió composer.lock
if ! cmp -s composer.lock vendor/.lock; then
  composer install --no-interaction
  cp composer.lock vendor/.lock
fi

php artisan migrate --force

# Siembra solo una base nueva, para no recrear datos borrados
users=$(php -r '$p = new PDO("pgsql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); echo $p->query("select count(*) from users")->fetchColumn();')
if [ "$users" = "0" ]; then
  php artisan db:seed --force
fi

exec "$@"
