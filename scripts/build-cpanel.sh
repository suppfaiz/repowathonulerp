#!/usr/bin/env bash
set -euo pipefail
cd "$(git rev-parse --show-toplevel)"
mode=${1:---zip}
if [[ "$mode" != --git && "$mode" != --zip ]]; then
    echo "Gunakan --git atau --zip." >&2
    exit 1
fi
if [ -n "$(git status --porcelain)" ]; then
    echo "Simpan perubahan dalam commit sebelum membuat paket dari HEAD." >&2
    exit 1
fi

project="$PWD"
source_commit=$(git rev-parse HEAD)
revision=$(git rev-parse --short HEAD)
mkdir -p dist
output="$PWD/dist/erp-wathonul-cpanel-$revision.zip"
stage=$(mktemp -d)
trap 'python3 -c "import shutil, sys; shutil.rmtree(sys.argv[1])" "$stage"' EXIT
runtime=(app artisan bootstrap config database/factories database/migrations database/seeders
    public resources routes .env.production.example composer.json composer.lock)
git archive "$source_commit" -- "${runtime[@]}" package.json package-lock.json vite.config.js \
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
    if [[ "$mode" == --git ]]; then
        python3 "$project/scripts/cpanel/prepare.py" Mulai.html
        cp "$project/docs/cpanel-git.md" README.md
        exit 0
    fi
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
if [[ "$mode" == --zip ]]; then
    shasum -a 256 "$output"
    exit 0
fi

# Use an isolated index. Preserve source blobs and add only fresh production artifacts.
export GIT_INDEX_FILE="$stage/release.index"
git read-tree --empty
git ls-tree -rz "$source_commit" -- "${runtime[@]}" .gitignore storage \
    | git update-index -z --index-info
git --work-tree="$stage" -c core.autocrlf=false add -f -- vendor public/build Mulai.html README.md
tree=$(git write-tree)
git ls-tree -r --name-only "$tree" | python3 -c '
import sys
paths = set(sys.stdin.read().splitlines())
required = {"vendor/autoload.php", "public/build/manifest.json", "public/.htaccess",
            "storage/app/private/.gitignore", "bootstrap/cache/.gitignore", "Mulai.html"}
unsafe = [path for path in paths if
    (path.startswith(("storage/", "bootstrap/cache/")) and not path.endswith("/.gitignore"))
    or path.startswith(("node_modules/", "public/storage/"))
    or path.endswith((".env", ".sqlite", ".log", ".sql"))
    or path == "public/hot"]
if unsafe or required - paths:
    sys.exit("Berkas rilis tidak sesuai: " + str(unsafe + list(required - paths)))
'
# Keep releases fast-forwardable for cPanel. Never overwrite a divergent branch.
parent="$source_commit"
if git rev-parse --verify --quiet refs/remotes/origin/cpanel >/dev/null; then
    parent=$(git rev-parse refs/remotes/origin/cpanel)
fi
old=$(git rev-parse --verify --quiet refs/heads/cpanel || true)
if [[ -n "$old" ]]; then
    if ! git merge-base --is-ancestor "$old" "$parent"; then
        echo "Periksa branch cpanel lokal yang belum disinkronkan." >&2
        exit 1
    fi
fi
release=$(git commit-tree "$tree" -p "$parent" -m "Release cPanel from $source_commit")
git update-ref refs/heads/cpanel "$release" "$old"
echo "Branch cpanel lokal siap diperiksa: $release"
