#!/usr/bin/env bash
#
# Volt Studio — deploy/update script. Run ON THE SERVER as the deploy user:
#
#   sudo -u deploy bash /var/www/volt-studio/deploy/deploy.sh [--seed]
#
# For the rsync flow, push code + locally built assets first (see DEPLOY.md),
# then run this script over SSH. For the git flow it pulls first.
#
#   --seed   (re)seed the demo dataset — first deploy only, or when you
#            deliberately want to reset demo data (php artisan db:seed).
#
# Never overwrites .env or database/database.sqlite.

set -euo pipefail

# Group-writable files so PHP-FPM (www-data) can write what the CLI creates.
umask 002

APP_DIR="${APP_DIR:-/var/www/volt-studio}"
PHP_BIN="${PHP_BIN:-php}"
SEED=0
for arg in "$@"; do
    case "$arg" in
        --seed) SEED=1 ;;
        *) echo "Unknown option: $arg (supported: --seed)" >&2; exit 1 ;;
    esac
done

log() { printf '\n\033[1;32m==> %s\033[0m\n' "$*"; }
die() { printf '\033[1;31mERROR: %s\033[0m\n' "$*" >&2; exit 1; }

[ "$(id -u)" -ne 0 ] || die "Run as the deploy user, not root: sudo -u deploy bash $0"
cd "$APP_DIR"

[ -f .env ] || die ".env missing. Copy deploy/env.production.example to .env and set APP_KEY first (DEPLOY.md)."
[ -f artisan ] || die "No artisan in ${APP_DIR} — upload the code first (DEPLOY.md)."
[ -f public/build/manifest.json ] || die \
    "public/build/manifest.json missing. Build assets locally (npm run build) and rsync public/build — do not run Node on the 1 GB server (DEPLOY.md)."

# Make sure the deploy scripts stay executable after rsync/git updates.
chmod +x deploy/*.sh 2>/dev/null || true

log "Maintenance mode on"
"$PHP_BIN" artisan down --retry=60 --refresh=15
trap '"$PHP_BIN" artisan up' EXIT

if [ -d .git ]; then
    log "Pulling latest code (git)"
    git pull --ff-only
else
    log "No .git directory — assuming code was pushed via rsync"
fi

log "Composer install (no dev, optimized autoloader)"
COMPOSER_NO_INTERACTION=1 composer install --no-dev --optimize-autoloader --prefer-dist --no-progress

log "Fixing storage/database permissions for www-data"
# Self-heal after rsync: group-writable + setgid so PHP-FPM can write.
# Only touch files we own: files created by PHP-FPM (www-data) already carry
# the www-data group via setgid, and chgrp/chmod on them would fail (they
# require ownership). With umask 002 on both sides they stay group-writable.
find storage bootstrap/cache database -user "$(id -un)" -exec chgrp www-data {} +
find storage bootstrap/cache database -user "$(id -un)" -exec chmod g+rwX {} +
find storage bootstrap/cache database -type d -user "$(id -un)" -exec chmod g+s {} +

log "Migrating"
"$PHP_BIN" artisan migrate --force

if [ "$SEED" -eq 1 ]; then
    log "Seeding demo data (DemoSeeder)"
    "$PHP_BIN" artisan db:seed --class=DemoSeeder --force
fi

log "Caching config, routes, views, events (php artisan optimize)"
"$PHP_BIN" artisan optimize

log "Maintenance mode off"
"$PHP_BIN" artisan up
trap - EXIT

log "Deploy complete: $(git rev-parse --short HEAD 2>/dev/null || echo 'rsync snapshot')"