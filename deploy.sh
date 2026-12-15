#!/bin/bash
set -e

echo "Deploing..."

# Спасаем локальные правки рабочей копии сервера в stash, иначе git pull падает
if [ -n "$(git status --porcelain)" ]; then
    git stash push -m "autostash-before-deploy $(date '+%F %T')" || true
fi

git pull origin main
php artisan down
php composer.phar install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan event:cache
php artisan route:cache
php artisan view:cache
php artisan up

echo "Done!"