#!/bin/sh
set -e
cd /var/www

# Direktori yang dimount sebagai volume harus bisa ditulis www-data.
mkdir -p \
  storage/framework/cache/data \
  storage/framework/sessions \
  storage/framework/views \
  storage/logs \
  storage/app/public \
  storage/app/private \
  bootstrap/cache \
  database
chown -R www-data:www-data storage bootstrap/cache database 2>/dev/null || true

# Berkas SQLite hidup di volume agar data bertahan antar-deploy.
db_file="${DB_DATABASE:-/var/www/database/database.sqlite}"
case "$db_file" in
  /*) mkdir -p "$(dirname "$db_file")" && touch "$db_file" ;;
esac

# Tautan storage publik (idempotent).
php artisan storage:link --force >/dev/null 2>&1 || true

# Migrasi skema setiap start (idempotent untuk SQLite).
php artisan migrate --force --no-interaction

# Konfigurasi dibaca dari environment server, jadi cache dibuat di sini, bukan saat build.
php artisan config:cache --no-interaction >/dev/null
php artisan route:cache --no-interaction >/dev/null 2>&1 || true
php artisan view:cache --no-interaction >/dev/null 2>&1 || true

exec "$@"
