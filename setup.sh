#!/usr/bin/env bash
# Jalankan sekali dari dalam folder proyek:  bash setup.sh
set -e
cd "$(dirname "$0")"
composer install
[ -f .env ] || cp .env.example .env
grep -q '^APP_KEY=.\+' .env || php artisan key:generate
touch database/database.sqlite
php artisan migrate --force
echo
echo "Selesai. Isi SHEET_CSV_URL di .env, lalu jalankan:"
echo "  php artisan sampah:sync"
echo "  php artisan serve"
