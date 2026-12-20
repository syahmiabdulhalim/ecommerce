#!/usr/bin/env bash
#
# Runs on the server (as the ecommerce user) after a release has been uploaded
# to /var/www/ecommerce/releases/<release>. Links shared files, migrates, seeds
# the template shop once, caches, then switches `current` in one step.
#
# Usage: bash activate.sh <release>

set -euo pipefail
umask 0002

APP_DIR="/var/www/ecommerce"
RELEASE="${1:?Usage: activate.sh <release>}"
RELEASE_DIR="$APP_DIR/releases/$RELEASE"
KEEP_RELEASES=3 # the shared droplet has little disk

cd "$RELEASE_DIR"

ln -sfn "$APP_DIR/shared/.env" .env
rm -rf storage
ln -sfn "$APP_DIR/shared/storage" storage
ln -sfn ../storage/app/public public/storage

php artisan migrate --force --no-interaction
# Once only: re-running it resets the template shop (docs/deploy-demo.md).
if [ ! -f "$APP_DIR/shared/.seeded" ]; then
    php artisan db:seed --class=TemplateStoreSeeder --force --no-interaction
    touch "$APP_DIR/shared/.seeded"
fi
# Routes are cached with STORE_MODE from .env, so .env must be final before this.
php artisan optimize

ln -sfn "$RELEASE_DIR" "$APP_DIR/current.next"
mv -Tf "$APP_DIR/current.next" "$APP_DIR/current"

# OPcache does not re-check files, so reload PHP to pick up the new code.
sudo /usr/bin/systemctl reload php8.3-fpm

ls -1dt "$APP_DIR"/releases/*/ | tail -n +$((KEEP_RELEASES + 1)) | xargs -r rm -rf

echo "Release $RELEASE is live."
