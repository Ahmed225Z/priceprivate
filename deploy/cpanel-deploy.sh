#!/bin/bash
# Runs from cPanel Git Version Control (.cpanel.yml) on every "Deploy HEAD Commit".
# Safe to run again: migrations are incremental, seeding happens once.
# Local testing: PHP=/path/to/php COMPOSER_BIN=/path/to/composer.phar bash deploy/cpanel-deploy.sh
set -euo pipefail
cd "$(dirname "$0")/.."

PHP="${PHP:-/opt/cpanel/ea-php84/root/usr/bin/php}"
if [ -z "${COMPOSER_BIN:-}" ]; then
  for c in /usr/local/bin/composer /opt/cpanel/composer/bin/composer "$(command -v composer 2>/dev/null || true)" "$HOME/composer.phar"; do
    if [ -n "$c" ] && [ -f "$c" ]; then COMPOSER_BIN="$c"; break; fi
  done
fi
COMPOSER_BIN="${COMPOSER_BIN:-}"
LOG=storage/logs/deploy.log
mkdir -p storage/logs
# Log to the console and the file with a plain pipe (no process substitution, no /dev/fd).
if [ -z "${PP_DEPLOY_INNER:-}" ]; then
  PP_DEPLOY_INNER=1 bash "$0" "$@" 2>&1 | tee -a "$LOG"
  exit "${PIPESTATUS[0]}"
fi
echo "=== deploy $(date -u +%FT%TZ) commit $(git rev-parse --short HEAD 2>/dev/null || echo ?) ==="

[ -x "$PHP" ] || { echo "ERROR: PHP 8.4 not found at $PHP. Install ea-php84 / pick 8.4 in MultiPHP Manager."; exit 1; }
[ -n "$COMPOSER_BIN" ] && [ -f "$COMPOSER_BIN" ] || { echo "ERROR: composer not found (tried /usr/local/bin/composer, /opt/cpanel/composer/bin/composer, PATH, ~/composer.phar)."; exit 1; }
echo "using composer $COMPOSER_BIN"
[ -f .env ] || { echo "ERROR: .env is missing. Create it from .env.example first."; exit 1; }

# Never use whatever `php` is on PATH (the CLI default can be 8.2). Put the chosen PHP first so
# composer scripts and any child `php` call use it too.
export PATH="$(dirname "$PHP"):$PATH"
"$PHP" -r 'exit(PHP_VERSION_ID >= 80400 ? 0 : 1);' || { echo "ERROR: $PHP is $("$PHP" -r 'echo PHP_VERSION;'), need 8.4+."; exit 1; }
echo "using PHP $("$PHP" -r 'echo PHP_VERSION;') at $PHP"

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/app/public bootstrap/cache
chmod -R u+rwX,g+rX storage bootstrap/cache

"$PHP" "$COMPOSER_BIN" install --no-dev --prefer-dist --optimize-autoloader --no-interaction

grep -Eq '^APP_KEY=.+' .env || "$PHP" artisan key:generate --force

[ -e public/storage ] || "$PHP" artisan storage:link
"$PHP" artisan migrate --force

# Plans, ad slots, settings and the admin user: once only (the seeders would reset plan prices again).
if [ ! -f storage/app/.seeded ]; then
  "$PHP" artisan db:seed --force
  touch storage/app/.seeded
fi

"$PHP" artisan filament:assets
"$PHP" artisan optimize:clear
echo "=== deploy done ==="
