#!/bin/sh
set -e

# Při prvním spuštění (nebo po smazání vendor/) nainstaluje závislosti a autoloader
if [ ! -f vendor/autoload.php ]; then
    echo "Instaluji závislosti přes Composer..."
    composer install --no-interaction --prefer-dist
fi

exec docker-php-entrypoint "$@"
