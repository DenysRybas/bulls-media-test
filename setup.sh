#!/usr/bin/env bash
#
# Sets up Sheets Importer on a clean Ubuntu 24.04 machine: PHP 8.5 + FPM, Composer, Node 22,
# MySQL, Nginx, cron for the scheduler and Supervisor for the queue worker.
#
# Run it from the cloned repository as a regular user with sudo rights (not as root):
#
#     sudo git clone <repository-url> /var/www/sheets-importer
#     sudo chown -R "$USER":www-data /var/www/sheets-importer
#     cd /var/www/sheets-importer && ./setup.sh
#
# Safe to run again: it skips what is already in place and keeps the existing .env and data.
#
# Environment overrides:
#     APP_URL      public URL of the app (default: http://<first IP of this machine>)
#     SERVER_NAME  Nginx server_name (default: _ , any host)

set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_NAME_SLUG="sheets-importer"
PHP_VERSION="8.5"
NODE_MAJOR="22"
APP_USER="$(id -un)"
SERVER_NAME="${SERVER_NAME:-_}"

info() { printf '\n\033[1;34m==> %s\033[0m\n' "$*"; }
warn() { printf '\033[1;33mWarning: %s\033[0m\n' "$*"; }
fail() { printf '\033[1;31mError: %s\033[0m\n' "$*" >&2; exit 1; }

# Reads KEY from .env, without surrounding quotes.
env_get() {
    { grep -E "^$1=" "$APP_DIR/.env" || true; } | tail -n 1 | cut -d= -f2- | sed -E 's/^"(.*)"$/\1/'
}

# Sets KEY=VALUE in .env, replacing an existing (or commented-out) line or appending one.
env_set() {
    local key="$1" value="$2"
    if grep -qE "^#? ?$key=" "$APP_DIR/.env"; then
        sed -i -E "s|^#? ?$key=.*|$key=$value|" "$APP_DIR/.env"
    else
        echo "$key=$value" >> "$APP_DIR/.env"
    fi
}

# ---------------------------------------------------------------------------------------------
info "Checking the environment"

[[ $EUID -ne 0 ]] || fail "run this script as a regular user with sudo rights, not as root."
[[ -f "$APP_DIR/artisan" ]] || fail "run setup.sh from the project root (artisan not found in $APP_DIR)."

if ! grep -q 'VERSION_ID="24.04"' /etc/os-release 2>/dev/null; then
    warn "this script is written for Ubuntu 24.04; other versions may need changes."
fi

if ! sudo -u www-data test -r "$APP_DIR/artisan" 2>/dev/null && id www-data >/dev/null 2>&1; then
    fail "www-data cannot read $APP_DIR. Move the project under /var/www (see the comment at the top of this script)."
fi

sudo -v

# ---------------------------------------------------------------------------------------------
info "Installing system packages"

sudo apt-get update -y
sudo DEBIAN_FRONTEND=noninteractive apt-get install -y \
    software-properties-common ca-certificates curl git unzip gnupg \
    nginx mysql-server supervisor cron acl

if ! grep -rqs "ondrej/php" /etc/apt/sources.list.d/; then
    sudo add-apt-repository -y ppa:ondrej/php
    sudo apt-get update -y
fi

sudo DEBIAN_FRONTEND=noninteractive apt-get install -y \
    "php$PHP_VERSION-cli" "php$PHP_VERSION-fpm" "php$PHP_VERSION-mysql" "php$PHP_VERSION-mbstring" \
    "php$PHP_VERSION-xml" "php$PHP_VERSION-curl" "php$PHP_VERSION-zip" "php$PHP_VERSION-bcmath" \
    "php$PHP_VERSION-intl"

if ! command -v composer >/dev/null; then
    info "Installing Composer"
    curl -sS https://getcomposer.org/installer -o /tmp/composer-setup.php
    sudo php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
    rm -f /tmp/composer-setup.php
fi

if [[ "$(node --version 2>/dev/null || true)" != "v$NODE_MAJOR."* ]]; then
    info "Installing Node $NODE_MAJOR"
    curl -fsSL "https://deb.nodesource.com/setup_$NODE_MAJOR.x" | sudo -E bash -
    sudo apt-get install -y nodejs
fi

sudo systemctl enable --now mysql "php$PHP_VERSION-fpm" nginx supervisor cron

# ---------------------------------------------------------------------------------------------
info "Preparing .env"

if [[ ! -f "$APP_DIR/.env" ]]; then
    cp "$APP_DIR/.env.example" "$APP_DIR/.env"

    default_url="http://$(hostname -I | awk '{print $1}')"
    env_set APP_ENV production
    env_set APP_DEBUG false
    env_set APP_URL "${APP_URL:-$default_url}"
    env_set LOG_LEVEL warning
    env_set DB_HOST 127.0.0.1
    env_set DB_DATABASE sheets_importer
    env_set DB_USERNAME sheets_importer
    env_set DB_PASSWORD "$(openssl rand -hex 16)"
    echo "Created .env with a generated database password."
else
    echo ".env exists, keeping it."
    [[ -z "${APP_URL:-}" ]] || env_set APP_URL "$APP_URL"
fi

# .env holds the database password and the app key: readable by you and PHP, nobody else.
sudo chgrp www-data "$APP_DIR/.env"
chmod 640 "$APP_DIR/.env"

DB_DATABASE="$(env_get DB_DATABASE)"
DB_USERNAME="$(env_get DB_USERNAME)"
DB_PASSWORD="$(env_get DB_PASSWORD)"

[[ "$DB_DATABASE" =~ ^[A-Za-z0-9_]+$ ]] || fail "DB_DATABASE in .env must contain only letters, digits and underscores."
[[ "$DB_USERNAME" =~ ^[A-Za-z0-9_]+$ ]] || fail "DB_USERNAME in .env must contain only letters, digits and underscores."
[[ "$DB_PASSWORD" != *"'"* ]] || fail "DB_PASSWORD in .env must not contain a single quote."

# ---------------------------------------------------------------------------------------------
info "Creating the database and user"

# The importer creates and alters target tables, so the app user needs full rights on its schema.
# The `testing` database lets `php artisan test` run on this machine.
sudo mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`$DB_DATABASE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS \`testing\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DB_USERNAME'@'localhost' IDENTIFIED BY '$DB_PASSWORD';
ALTER USER '$DB_USERNAME'@'localhost' IDENTIFIED BY '$DB_PASSWORD';
GRANT ALL PRIVILEGES ON \`$DB_DATABASE\`.* TO '$DB_USERNAME'@'localhost';
GRANT ALL PRIVILEGES ON \`testing\`.* TO '$DB_USERNAME'@'localhost';
FLUSH PRIVILEGES;
SQL

# ---------------------------------------------------------------------------------------------
info "Setting file permissions"

# Both you (artisan from the shell) and www-data (PHP-FPM, cron, queue worker) write to storage
# and bootstrap/cache. Default ACLs keep files created by either one writable by the other.
mkdir -p "$APP_DIR/storage/app/private/google" "$APP_DIR/storage/logs"
sudo chown -R "$APP_USER":www-data "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
sudo setfacl -R -m "u:www-data:rwX,u:$APP_USER:rwX" -m "d:u:www-data:rwX,d:u:$APP_USER:rwX" \
    "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"

CREDENTIALS_FILE="$APP_DIR/storage/app/private/google/credentials.json"
if [[ -f "$CREDENTIALS_FILE" ]]; then
    sudo chmod 640 "$CREDENTIALS_FILE"
fi

# ---------------------------------------------------------------------------------------------
info "Installing the application"

cd "$APP_DIR"

# Dev packages are installed too: the demo seeder uses model factories (Faker),
# and reviewers may want to run the test suite on this machine.
composer install --no-interaction --optimize-autoloader

if [[ -z "$(env_get APP_KEY)" ]]; then
    php artisan key:generate --force --no-interaction
fi

php artisan migrate --force --no-interaction

users_count="$(sudo mysql -N -B -e "SELECT COUNT(*) FROM \`$DB_DATABASE\`.users")"
if [[ "$users_count" == "0" ]]; then
    php artisan db:seed --force --no-interaction
    echo "Seeded the admin user and the demo import config."
else
    echo "Database already has users, skipping the seeder."
fi

npm ci
npm run build

php artisan optimize --no-interaction

# ---------------------------------------------------------------------------------------------
info "Configuring Nginx"

sudo tee "/etc/nginx/sites-available/$APP_NAME_SLUG" >/dev/null <<NGINX
server {
    listen 80;
    server_name $SERVER_NAME;
    root $APP_DIR/public;
    index index.php;

    charset utf-8;
    client_max_body_size 10m;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php$PHP_VERSION-fpm.sock;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
    }

    location ~ /\.(?!well-known) {
        deny all;
    }
}
NGINX

sudo ln -sfn "/etc/nginx/sites-available/$APP_NAME_SLUG" "/etc/nginx/sites-enabled/$APP_NAME_SLUG"
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl reload nginx

# ---------------------------------------------------------------------------------------------
info "Configuring the scheduler (cron)"

echo "* * * * * www-data cd $APP_DIR && php artisan schedule:run >> /dev/null 2>&1" \
    | sudo tee "/etc/cron.d/$APP_NAME_SLUG" >/dev/null
sudo chmod 644 "/etc/cron.d/$APP_NAME_SLUG"

# ---------------------------------------------------------------------------------------------
info "Configuring the queue worker (Supervisor)"

sudo tee "/etc/supervisor/conf.d/$APP_NAME_SLUG-worker.conf" >/dev/null <<SUPERVISOR
[program:$APP_NAME_SLUG-worker]
command=php $APP_DIR/artisan queue:work --sleep=3 --tries=1 --max-time=3600
directory=$APP_DIR
user=www-data
autostart=true
autorestart=true
stopwaitsecs=3600
redirect_stderr=true
stdout_logfile=$APP_DIR/storage/logs/worker.log
SUPERVISOR

sudo supervisorctl reread
sudo supervisorctl update
php artisan queue:restart --no-interaction

# ---------------------------------------------------------------------------------------------
info "Done"

echo "App URL:  $(env_get APP_URL)"
echo "Login:    admin@example.com / password  (change it under Settings → Password)"

if [[ ! -f "$CREDENTIALS_FILE" ]]; then
    echo
    warn "no Google key at storage/app/private/google/credentials.json."
    echo "Imports will fail until you add one (README → Google API credentials), then run:"
    echo "    chmod 640 $CREDENTIALS_FILE"
fi

echo
echo "Try an import now:  php artisan sheets:import"
