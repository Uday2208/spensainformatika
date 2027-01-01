#!/usr/bin/env bash
# Gerbang rutin sebelum push spensainformatika.
# Pemeriksaan yang sama persis dengan GitHub Actions (.github/workflows/ci.yml):
#   1. composer audit   — gagal bila ada paket ber-advisory
#   2. pint --test      — gagal bila format kode melanggar
#   3. php artisan test — gagal bila ada test merah
# Jalankan dari mana pun:  bash scripts/gerbang.sh
set -euo pipefail

cd "$(dirname "$0")/.."

if [ ! -d vendor ]; then
    echo "== Pasang dependensi PHP =="
    composer install --no-interaction --prefer-dist --no-progress
fi

if [ ! -f .env ]; then
    cp .env.example .env
    php artisan key:generate --force
fi

echo "== Gerbang 1/3: keamanan paket (composer audit) =="
composer audit --no-interaction

echo "== Gerbang 2/3: format kode (Pint) =="
vendor/bin/pint --test

echo "== Gerbang 3/3: unit test =="
php artisan test

echo "GERBANG LOLOS: audit bersih, format rapi, test hijau."
