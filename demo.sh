#!/usr/bin/env bash
set -eu
cd "$(dirname "$0")"
command -v php >/dev/null || { echo "Pasang PHP 8.2 atau lebih baru."; exit 1; }
if [ ! -f vendor/autoload.php ] || [ ! -d vendor/spatie/laravel-permission ]; then composer install --no-interaction --prefer-dist; fi
if [ ! -f .env ]; then
  if [ -s database/database.sqlite ]; then echo "Database sudah berisi data. Periksa konfigurasi .env."; exit 1; fi
  umask 077
  cp .env.example .env
  touch database/database.sqlite
  php artisan key:generate
  php artisan migrate --seed
  echo "Kata sandi default untuk akun demo lokal"
  grep '^DEMO_PASSWORD=' .env
  echo "Login pertama dengan admin@sakura.test"
else
  php artisan migrate --no-interaction
fi
php artisan serve --no-reload --host=127.0.0.1 --port=8000
