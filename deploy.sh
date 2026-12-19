#!/usr/bin/env bash
set -e

echo "Deploying Safa Shop..."

mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache database
mkdir -p public/uploads/banners public/uploads/categories public/uploads/brands public/uploads/products public/uploads/site

if [ ! -f .env ]; then
  cp .env.example .env
fi

composer install --no-dev --optimize-autoloader --no-interaction

if ! grep -q "^APP_KEY=base64:" .env; then
  php artisan key:generate --force
fi

if [ ! -f database/database.sqlite ]; then
  touch database/database.sqlite
fi

chmod -R 775 storage bootstrap/cache database public/uploads || true

php artisan migrate --force
php artisan db:seed --force

php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Safa Shop deployment complete!"
