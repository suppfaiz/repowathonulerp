#!/usr/bin/env bash
set -euo pipefail
cd "$(git rev-parse --show-toplevel)"
if [ -n "$(git status --porcelain)" ]; then
    echo "Simpan perubahan dalam commit sebelum membuat paket dari HEAD." >&2
    exit 1
fi

project="$PWD"
revision=$(git rev-parse --short HEAD)
mkdir -p dist
output="$PWD/dist/erp-wathonul-cpanel-$revision.zip"
stage=$(mktemp -d)
trap 'python3 -c "import shutil, sys; shutil.rmtree(sys.argv[1])" "$stage"' EXIT
git archive HEAD -- app artisan bootstrap config database/factories database/migrations database/seeders \
    public resources routes .env.production.example composer.json composer.lock package.json package-lock.json vite.config.js \
    | tar -xf - -C "$stage"
(
    cd "$stage"
    mkdir -p storage/app/{private,public} storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache
    composer validate --strict
    composer audit --locked --no-dev
    composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress
    composer check-platform-reqs --no-dev
    npm ci --no-audit
    npm audit
    npm run build
    test -f public/build/manifest.json
    test -f public/.htaccess
    test ! -e public/hot
    test ! -e public/storage
    test ! -e .env
    test ! -e bootstrap/cache/config.php
    zip -q -r package.zip .env.production.example app artisan bootstrap composer.json composer.lock config database \
        public resources routes storage vendor -x 'bootstrap/cache/*.php' '*/.git/*' '*/.env' '*.sqlite' '*.log'
    unzip -tq package.zip
    mv package.zip aplikasi.zip
    python3 "$project/scripts/cpanel/prepare.py" Mulai.html
    cp "$project/docs/cpanel-deployment.md" PANDUAN.txt
    zip -q -0 rilis.zip aplikasi.zip Mulai.html PANDUAN.txt
    unzip -tq rilis.zip
    mv rilis.zip "$output"
)
shasum -a 256 "$output"
