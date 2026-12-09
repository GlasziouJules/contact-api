#!/bin/sh
set -e

if [ "$1" = 'php-fpm' ]; then
    echo "Attente de la base de données..."
    until php bin/console dbal:run-sql -q "SELECT 1" > /dev/null 2>&1; do
        sleep 1
    done

    echo "Exécution des migrations..."
    php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

    php bin/console cache:clear
    chown -R www-data:www-data var
fi

exec docker-php-entrypoint "$@"
