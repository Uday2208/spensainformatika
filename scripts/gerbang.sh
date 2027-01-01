#!/usr/bin/env bash
# Gerbang rutin sebelum push spensainformatika.
# Pemeriksaan yang sama persis dengan GitHub Actions (.github/workflows/ci.yml):
#   1. pindai-secret    — gagal bila ada pola secret bocor
#   2. composer audit   — gagal bila ada paket ber-advisory
#   3. pint --test      — gagal bila format kode melanggar
#   4. php artisan test — gagal bila ada test merah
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

echo "== Gerbang 1/4: pindai secret bocor =="
python3 scripts/pindai-secret.py .

echo "== Gerbang 2/4: keamanan paket (composer audit) =="
composer audit --no-interaction

echo "== Gerbang 3/4: format kode (Pint) =="
vendor/bin/pint --test

echo "== Gerbang 4/4: unit test =="
php artisan test

echo "GERBANG LOLOS: secret bersih, audit bersih, format rapi, test hijau."
