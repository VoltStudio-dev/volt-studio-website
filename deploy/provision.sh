#!/usr/bin/env bash
#
# Volt Studio — server provisioning for a fresh Hetzner Cloud CPX02
# (1 vCPU / 1 GB RAM / 20 GB NVMe) running Ubuntu 24.04/26.04 or Debian 13, x86_64.
#
# Run as root:
#   DOMAIN=voltstudio.example bash deploy/provision.sh
#   # or: bash deploy/provision.sh voltstudio.example
#
# Idempotent: safe to re-run. Installs PHP (composer.json requires ^8.3),
# nginx, Composer, SQLite, certbot, ufw, fail2ban, unattended-upgrades,
# adds 2 GB swap, creates the "deploy" user and /var/www/volt-studio,
# installs the nginx site and the nightly backup cron job.
#
# Does NOT request a TLS certificate (DNS must point here first — see DEPLOY.md).

set -euo pipefail

# --------------------------------------------------------------------------
# Configuration (override via environment)
# --------------------------------------------------------------------------
PHP_VERSION="${PHP_VERSION:-}"             # default chosen after OS detection: 8.5 (distro) on Ubuntu 26.04, else 8.4 (ondrej PPA / sury)
APP_DIR="${APP_DIR:-/var/www/volt-studio}"
APP_USER="${APP_USER:-deploy}"
DOMAIN="${1:-${DOMAIN:-_}}"                # "_" = catch-all until DNS is set up
SWAP_SIZE="${SWAP_SIZE:-2G}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/volt-studio}"

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

log() { printf '\n\033[1;32m==> %s\033[0m\n' "$*"; }
die() { printf '\033[1;31mERROR: %s\033[0m\n' "$*" >&2; exit 1; }

[ "$(id -u)" -eq 0 ] || die "Run as root (sudo bash deploy/provision.sh)."
[ "$(uname -m)" = "x86_64" ] || die "This script targets x86_64 (CPX02). For ARM (CAX) the sury/PPA repos do not apply."
[[ "$DOMAIN" =~ ^[A-Za-z0-9._-]+$ ]] || die "Invalid DOMAIN: $DOMAIN"

# --------------------------------------------------------------------------
# OS detection
# --------------------------------------------------------------------------
. /etc/os-release
case "${ID:-}" in
    ubuntu)
        case "${VERSION_ID:-}" in
            24.04|26.04) ;;
            *) echo "WARNING: tested on Ubuntu 24.04/26.04, found ${VERSION_ID:-unknown}." ;;
        esac
        ;;
    debian)
        [ "${VERSION_ID:-}" = "13" ] || echo "WARNING: tested on Debian 13, found ${VERSION_ID:-unknown}."
        ;;
    *)
        die "Unsupported OS: ${ID:-unknown}. Use Ubuntu 24.04/26.04 or Debian 13."
        ;;
esac

# PHP source: the ondrej PPA is frozen (only 22.04/24.04, no 26.04 packages).
# Ubuntu 26.04 ships PHP 8.5 in the official archive (composer.json requires
# ^8.3), so use the distro PHP there — no third-party repo needed.
# Ubuntu 24.04 keeps the ondrej PPA (8.4); Debian 13 uses sury (8.4).
if [ "$ID" = "ubuntu" ] && [ "${VERSION_ID:-}" = "26.04" ]; then
    USE_DISTRO_PHP=1
    PHP_VERSION="${PHP_VERSION:-8.5}"
else
    USE_DISTRO_PHP=0
    PHP_VERSION="${PHP_VERSION:-8.4}"
fi

export DEBIAN_FRONTEND=noninteractive

log "Base packages"
apt-get update -y
apt-get install -y --no-install-recommends \
    ca-certificates curl gnupg git unzip sqlite3 rsync \
    nginx ufw fail2ban unattended-upgrades cron \
    certbot python3-certbot-nginx

# --------------------------------------------------------------------------
# PHP repository (distro on Ubuntu 26.04, ondrej PPA on 24.04, sury on Debian)
# + PHP packages
# --------------------------------------------------------------------------
log "PHP ${PHP_VERSION} repository and packages"
if [ "$USE_DISTRO_PHP" -eq 1 ]; then
    # Distro PHP from the official Ubuntu archive (base apt-get update above
    # already refreshed the lists). Verify the requested version exists.
    # grep without -q: it must consume all input, else apt-cache gets SIGPIPE
    # and `set -o pipefail` would fail the check even on a match.
    apt-cache policy "php${PHP_VERSION}-fpm" | grep 'Candidate: [0-9]' >/dev/null \
        || die "php${PHP_VERSION}-fpm not in the Ubuntu ${VERSION_ID} archive. Unset PHP_VERSION to use the distro default."
elif [ "$ID" = "ubuntu" ]; then
    apt-get install -y --no-install-recommends software-properties-common
    if ! grep -rq "ondrej/php" /etc/apt/sources.list.d/ 2>/dev/null; then
        add-apt-repository -y ppa:ondrej/php
    fi
else
    if [ ! -f /usr/share/keyrings/deb.sury.org-php.gpg ]; then
        curl -fsSL https://packages.sury.org/php/apt.gpg -o /usr/share/keyrings/deb.sury.org-php.gpg
    fi
    echo "deb [signed-by=/usr/share/keyrings/deb.sury.org-php.gpg] https://packages.sury.org/php/ ${VERSION_CODENAME} main" \
        > /etc/apt/sources.list.d/php-sury.list
fi

apt-get update -y
# Extensions: Laravel 13 needs ctype, filter, hash, mbstring, openssl, session,
# tokenizer (php*-common/cli); this app additionally needs pdo_sqlite/sqlite3,
# dom/xml, curl, zip (Composer), intl (locale formatting).
apt-get install -y --no-install-recommends \
    "php${PHP_VERSION}-fpm" \
    "php${PHP_VERSION}-cli" \
    "php${PHP_VERSION}-sqlite3" \
    "php${PHP_VERSION}-mbstring" \
    "php${PHP_VERSION}-xml" \
    "php${PHP_VERSION}-curl" \
    "php${PHP_VERSION}-zip" \
    "php${PHP_VERSION}-intl"

# --------------------------------------------------------------------------
# Composer (official installer, signature-verified)
# --------------------------------------------------------------------------
if ! command -v composer >/dev/null 2>&1; then
    log "Installing Composer"
    COMPOSER_SETUP="$(mktemp /tmp/composer-setup.XXXXXX)"
    EXPECTED_CHECKSUM="$(php -r 'copy("https://composer.github.io/installer.sig", "php://stdout");')"
    php -r "copy('https://getcomposer.org/installer', '${COMPOSER_SETUP}');"
    ACTUAL_CHECKSUM="$(php -r "echo hash_file('sha384', '${COMPOSER_SETUP}');")"
    [ "$EXPECTED_CHECKSUM" = "$ACTUAL_CHECKSUM" ] || { rm -f "$COMPOSER_SETUP"; die "Composer installer checksum mismatch."; }
    php "$COMPOSER_SETUP" --install-dir=/usr/local/bin --filename=composer --quiet
    rm -f "$COMPOSER_SETUP"
fi
composer --version

# --------------------------------------------------------------------------
# PHP tuning for a 1 GB box
# --------------------------------------------------------------------------
log "Tuning PHP-FPM (ondemand, 10 children max) and php.ini"
FPM_POOL="/etc/php/${PHP_VERSION}/fpm/pool.d/www.conf"
sed -i \
    -e 's/^pm = .*/pm = ondemand/' \
    -e 's/^;\?pm.max_children = .*/pm.max_children = 10/' \
    -e 's/^;\?pm.process_idle_timeout = .*/pm.process_idle_timeout = 10s/' \
    -e 's/^;\?pm.max_requests = .*/pm.max_requests = 500/' \
    "$FPM_POOL"
# Group-writable files (with the setgid dirs below) so PHP-FPM and the deploy
# user can both append to logs / compiled views created by the other. FPM has
# no pool umask directive — set it on the service (children inherit it).
install -d "/etc/systemd/system/php${PHP_VERSION}-fpm.service.d"
cat > "/etc/systemd/system/php${PHP_VERSION}-fpm.service.d/umask.conf" <<'EOF'
[Service]
UMask=0002
EOF
systemctl daemon-reload

FPM_INI="/etc/php/${PHP_VERSION}/fpm/php.ini"
sed -i \
    -e 's/^memory_limit = .*/memory_limit = 256M/' \
    -e 's/^post_max_size = .*/post_max_size = 8M/' \
    -e 's/^upload_max_filesize = .*/upload_max_filesize = 8M/' \
    -e 's/^expose_php = .*/expose_php = Off/' \
    "$FPM_INI"

# CLI needs headroom for Composer on 1 GB + swap.
sed -i 's/^memory_limit = .*/memory_limit = 512M/' "/etc/php/${PHP_VERSION}/cli/php.ini"

systemctl enable "php${PHP_VERSION}-fpm"
systemctl restart "php${PHP_VERSION}-fpm"

# --------------------------------------------------------------------------
# 2 GB swap file (idempotent)
# --------------------------------------------------------------------------
if ! swapon --show=NAME --noheadings | grep -q '^/swapfile$'; then
    log "Creating ${SWAP_SIZE} swap file"
    if [ ! -f /swapfile ]; then
        fallocate -l "$SWAP_SIZE" /swapfile || dd if=/dev/zero of=/swapfile bs=1M count=2048 status=none
    fi
    chmod 600 /swapfile
    mkswap /swapfile
    swapon /swapfile
fi
grep -q '^/swapfile ' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
echo 'vm.swappiness = 10' > /etc/sysctl.d/99-volt-studio-swappiness.conf
sysctl -q -w vm.swappiness=10

# --------------------------------------------------------------------------
# Deploy user (no password; SSH via the same key as root)
# --------------------------------------------------------------------------
log "Deploy user '${APP_USER}'"
if ! id "$APP_USER" >/dev/null 2>&1; then
    adduser --disabled-password --gecos "Volt Studio deploy" "$APP_USER"
fi
usermod -aG www-data "$APP_USER"
if [ -f /root/.ssh/authorized_keys ] && [ ! -f "/home/${APP_USER}/.ssh/authorized_keys" ]; then
    install -d -m 700 -o "$APP_USER" -g "$APP_USER" "/home/${APP_USER}/.ssh"
    install -m 600 -o "$APP_USER" -g "$APP_USER" /root/.ssh/authorized_keys "/home/${APP_USER}/.ssh/authorized_keys"
fi

# --------------------------------------------------------------------------
# App directory skeleton + permissions (code arrives via rsync or git later)
# --------------------------------------------------------------------------
log "App directory ${APP_DIR}"
mkdir -p "$APP_DIR" \
    "$APP_DIR/storage/app" \
    "$APP_DIR/storage/framework/cache/data" \
    "$APP_DIR/storage/framework/sessions" \
    "$APP_DIR/storage/framework/views" \
    "$APP_DIR/storage/logs" \
    "$APP_DIR/bootstrap/cache" \
    "$APP_DIR/database" \
    "$APP_DIR/public"

chown -R "$APP_USER":www-data "$APP_DIR"
find "$APP_DIR" -type d -exec chmod 755 {} +
find "$APP_DIR" -type f -exec chmod 644 {} +
# Writable by PHP-FPM (www-data) and the deploy user; setgid keeps the group.
chmod -R g+w "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" "$APP_DIR/database"
find "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" "$APP_DIR/database" -type d -exec chmod g+s {} +

if [ ! -f "$APP_DIR/database/database.sqlite" ]; then
    touch "$APP_DIR/database/database.sqlite"
fi
chown "$APP_USER":www-data "$APP_DIR/database/database.sqlite"
chmod 664 "$APP_DIR/database/database.sqlite"

# --------------------------------------------------------------------------
# nginx site from template (__DOMAIN__ / __PHP_VERSION__ placeholders)
# --------------------------------------------------------------------------
log "nginx site for '${DOMAIN}'"
[ -f "$SCRIPT_DIR/nginx.conf" ] || die "deploy/nginx.conf not found next to provision.sh."
sed -e "s/__DOMAIN__/${DOMAIN}/g" -e "s/__PHP_VERSION__/${PHP_VERSION}/g" \
    "$SCRIPT_DIR/nginx.conf" > /etc/nginx/sites-available/volt-studio
ln -sf /etc/nginx/sites-available/volt-studio /etc/nginx/sites-enabled/volt-studio
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl enable nginx
systemctl reload nginx

# --------------------------------------------------------------------------
# Firewall: SSH + HTTP/HTTPS only
# --------------------------------------------------------------------------
log "ufw firewall"
ufw allow 22/tcp comment 'SSH'
ufw allow 80/tcp comment 'HTTP'
ufw allow 443/tcp comment 'HTTPS'
ufw --force enable
ufw status verbose

# --------------------------------------------------------------------------
# fail2ban: sshd jail
# --------------------------------------------------------------------------
log "fail2ban (sshd jail)"
cat > /etc/fail2ban/jail.d/sshd.local <<'EOF'
[sshd]
enabled = true
backend = systemd
maxretry = 5
findtime = 10m
bantime = 1h
EOF
systemctl enable fail2ban
systemctl restart fail2ban

# --------------------------------------------------------------------------
# unattended-upgrades: automatic security updates
# --------------------------------------------------------------------------
log "unattended-upgrades"
cat > /etc/apt/apt.conf.d/20auto-upgrades <<'EOF'
APT::Periodic::Update-Package-Lists "1";
APT::Periodic::Unattended-Upgrade "1";
EOF
systemctl enable unattended-upgrades

# --------------------------------------------------------------------------
# Nightly SQLite backup (script ships with the app code)
# --------------------------------------------------------------------------
log "Backup directory + cron"
mkdir -p "$BACKUP_DIR"
chown "$APP_USER":www-data "$BACKUP_DIR"
chmod 750 "$BACKUP_DIR"
cat > /etc/cron.d/volt-studio-backup <<EOF
SHELL=/bin/bash
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
15 3 * * * ${APP_USER} ${APP_DIR}/deploy/backup.sh >> ${BACKUP_DIR}/backup.log 2>&1
EOF
chmod 644 /etc/cron.d/volt-studio-backup
cat > /etc/logrotate.d/volt-studio-backup <<EOF
${BACKUP_DIR}/backup.log {
    weekly
    rotate 4
    compress
    missingok
    notifempty
    su ${APP_USER} www-data
}
EOF

# --------------------------------------------------------------------------
# Summary
# --------------------------------------------------------------------------
log "Provisioning complete"
cat <<EOF

PHP:        $(php -r 'echo PHP_VERSION;') (fpm socket: /run/php/php${PHP_VERSION}-fpm.sock)
Composer:   $(composer --version 2>/dev/null | head -1)
App dir:    ${APP_DIR}  (owner ${APP_USER}:www-data)
nginx:      /etc/nginx/sites-available/volt-studio  (server_name ${DOMAIN})
Swap:       $(swapon --show=NAME,SIZE --noheadings | tr '\n' ' ')
Backups:    ${BACKUP_DIR} nightly at 03:15 (cron: /etc/cron.d/volt-studio-backup)

Next steps (see DEPLOY.md):
  1. Upload the code (rsync from your machine, or git clone) into ${APP_DIR}.
  2. Create .env from deploy/env.production.example, set APP_KEY, domain, SMTP.
  3. Run: sudo -u ${APP_USER} bash ${APP_DIR}/deploy/deploy.sh --seed
  4. Once DNS points here: certbot --nginx -d ${DOMAIN} --redirect
EOF