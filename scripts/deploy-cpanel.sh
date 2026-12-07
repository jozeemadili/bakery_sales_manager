#!/usr/bin/env bash
# Deploy / update on cPanel. Run from the cPanel Terminal:
#   bash ~/bakery-app/scripts/deploy-cpanel.sh
# First time:  git clone https://github.com/jozeemadili/bakery_sales_manager.git ~/bakery-app && bash ~/bakery-app/scripts/deploy-cpanel.sh
set -euo pipefail

APP="$HOME/bakery-app"
WEB="$HOME/public_html"
PHP="${PHP:-/opt/cpanel/ea-php84/root/usr/bin/php}"
COMPOSER="$HOME/bin/composer.phar"

cd "$APP"
# Pull first, then run the freshly pulled copy of this script for the remaining steps.
if [ "${DEPLOY_PULLED:-0}" != 1 ]; then
    git pull --ff-only
    DEPLOY_PULLED=1 exec bash "$APP/scripts/deploy-cpanel.sh" "$@"
fi

# Composer (official installer, checksum verified)
if [ ! -f "$COMPOSER" ]; then
    mkdir -p "$HOME/bin"
    EXPECTED="$(curl -fsSL https://composer.github.io/installer.sig)"
    curl -fsSL -o "/tmp/composer-setup-$USER.php" https://getcomposer.org/installer
    ACTUAL="$("$PHP" -r "echo hash_file('sha384', '/tmp/composer-setup-$USER.php');")"
    [ "$EXPECTED" = "$ACTUAL" ] || { echo "Composer installer checksum mismatch"; exit 1; }
    "$PHP" -d allow_url_fopen=1 "/tmp/composer-setup-$USER.php" --install-dir="$HOME/bin" --filename=composer.phar --quiet
    rm -f "/tmp/composer-setup-$USER.php"
fi
"$PHP" -d allow_url_fopen=1 -d memory_limit=-1 "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction --no-progress

# Environment
[ -f .env ] || cp .env.production.example .env
grep -q '^APP_KEY=base64:' .env || "$PHP" artisan key:generate --force
if grep -q '^DB_CONNECTION=sqlite' .env; then touch database/database.sqlite; fi
mkdir -p storage/app/public storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
chmod -R u+rwX storage bootstrap/cache

"$PHP" artisan migrate --force

# Web root: link public assets, keep public_html's own files (cgi-bin, php.ini, .user.ini, .well-known)
for item in "$APP"/public/*; do
    name="$(basename "$item")"
    case "$name" in index.php|storage) continue ;; esac
    ln -sfn "$item" "$WEB/$name"
done
cp deploy/public_html/index.php "$WEB/index.php"
# Laravel rewrite rules, keeping any cPanel-managed block already in .htaccess
if [ -f "$WEB/.htaccess" ] && grep -q 'cPanel' "$WEB/.htaccess"; then
    { sed -n '/# BEGIN cPanel/,/# END cPanel/p' "$WEB/.htaccess"; cat public/.htaccess; } > "$WEB/.htaccess.new"
    mv "$WEB/.htaccess.new" "$WEB/.htaccess"
else
    cp public/.htaccess "$WEB/.htaccess"
fi
ln -sfn "$APP/storage/app/public" "$WEB/storage"

"$PHP" artisan optimize:clear >/dev/null
"$PHP" artisan optimize
echo "Deployed $(git log -1 --format='%h %s')"
