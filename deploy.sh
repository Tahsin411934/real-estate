#!/usr/bin/env bash
set -Eeuo pipefail
umask 0027

ROOT=/var/www/real-estate
SHA="${1:?Release commit is required}"
[[ "$SHA" =~ ^[a-f0-9]{40}$ ]] || { printf 'Invalid commit\n' >&2; exit 1; }
exec 9>"$ROOT/.deploy.lock"
flock -w 120 9
ARCHIVE="$ROOT/incoming/$SHA.tar.gz"
RELEASE="$ROOT/releases/$SHA-$(date -u +%Y%m%d%H%M%S)"
PREVIOUS=""
if [[ -L "$ROOT/current" || -d "$ROOT/current" ]]; then
    PREVIOUS="$(readlink -f "$ROOT/current" || true)"
fi
[[ "$PREVIOUS" == "$ROOT/releases/"* ]] || PREVIOUS=""
SWITCHED=0
DOWN=0
test -s "$ROOT/shared/.env"
test -s "$ARCHIVE"

recover() {
    local status=$?
    trap - ERR
    if [[ "$SWITCHED" == 1 && -n "$PREVIOUS" && -d "$PREVIOUS" ]]; then
        ln -s "$PREVIOUS" "$ROOT/.current-recovery"
        mv -Tf "$ROOT/.current-recovery" "$ROOT/current"
    fi
    if [[ "$DOWN" == 1 && -n "$PREVIOUS" && -f "$PREVIOUS/artisan" ]]; then
        php "$PREVIOUS/artisan" up || true
    fi
    printf 'Deployment failed. Previous release retained where available. Database migrations are not automatically reversed.\n' >&2
    exit "$status"
}
trap recover ERR

mkdir -p "$RELEASE" "$ROOT/shared/storage/app/private" "$ROOT/shared/storage/app/public" \
    "$ROOT/shared/storage/framework/cache/data" "$ROOT/shared/storage/framework/sessions" \
    "$ROOT/shared/storage/framework/views" "$ROOT/shared/storage/logs" "$ROOT/shared/backups"
tar -xzf "$ARCHIVE" -C "$RELEASE"
ln -s "$ROOT/shared/.env" "$RELEASE/.env"
ln -s "$ROOT/shared/storage" "$RELEASE/storage"
mkdir -p "$RELEASE/bootstrap/cache"
chmod -R g+rwX "$RELEASE/bootstrap/cache"
sudo chgrp -R www-data "$ROOT/shared/storage"
sudo chmod -R ug+rwX,o-rwx "$ROOT/shared/storage"
sudo find "$ROOT/shared/storage" -type d -exec chmod g+s {} +
cd "$RELEASE"
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress
composer check-platform-reqs --no-dev
sudo chgrp -R www-data "$RELEASE"
chmod -R u+rwX,g+rX,o-rwx "$RELEASE"
chmod -R g+rwX "$RELEASE/bootstrap/cache"
chmod g+s "$RELEASE/bootstrap/cache"
php artisan package:discover --no-ansi
php deploy/backup-database.php
if [[ -n "$PREVIOUS" && -f "$PREVIOUS/artisan" ]]; then
    php "$PREVIOUS/artisan" down --retry=30
    DOWN=1
fi
php artisan migrate --force --no-interaction
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link
# Artisan recreates cache files as the deploy user. Check access before switching.
sudo chgrp -R www-data "$RELEASE/bootstrap/cache"
chmod -R ug+rwX,o-rwx "$RELEASE/bootstrap/cache"
sudo -u www-data php artisan route:list --no-ansi > /dev/null
ln -s "$RELEASE" "$ROOT/.current-next"
mv -Tf "$ROOT/.current-next" "$ROOT/current"
SWITCHED=1
php artisan up
for path in /up /; do
    curl --fail --silent --show-error --max-time 30 --output /dev/null \
        --write-out "$path HTTP %{http_code}\n" "http://127.0.0.1:8081$path"
done
php artisan queue:restart
rm -f "$ARCHIVE"
trap - ERR
printf 'Deployed %s successfully\n' "$SHA"
