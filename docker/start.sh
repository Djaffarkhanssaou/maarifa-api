#!/bin/sh
# Démarrage sur Render : base à jour, puis serveur.
set -e

# Render génère une clé sans le préfixe attendu par Laravel.
if [ "${#APP_KEY}" -eq 44 ]; then
    export APP_KEY="base64:$APP_KEY"
fi

php artisan config:cache
php artisan route:cache
php artisan migrate --force
php artisan db:seed --force
exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}" --no-reload
