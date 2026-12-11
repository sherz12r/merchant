#!/bin/sh
set -eu

echo "Waiting for PostgreSQL..."
until php -r 'new PDO(getenv("DATABASE_URL"));' >/dev/null 2>&1; do
    sleep 1
done

php bin/console doctrine:migrations:migrate --no-interaction

exec "$@"
