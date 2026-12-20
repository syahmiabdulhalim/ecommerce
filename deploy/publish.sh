#!/usr/bin/env bash
#
# Builds origin/main from a clean clone on this machine (the 512 MB server is too
# small for npm builds), uploads it as a new release and makes it live.
# Usage: deploy/publish.sh [branch]

set -euo pipefail

HOST="${HOST:-ecommerce@159.223.88.219}"
KEY="${KEY:-$HOME/.ssh/id_ed25519_ecommerce_deploy}"
BRANCH="${1:-main}"
REPO="$(git -C "$(dirname "$0")/.." remote get-url origin)"
BUILD="$(mktemp -d)"
trap 'rm -rf "$BUILD"' EXIT
SSH="ssh -i $KEY -o IdentitiesOnly=yes"

git clone -q --depth 1 --branch "$BRANCH" "$REPO" "$BUILD"
cd "$BUILD"
npm ci --silent
npm run build
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist --no-progress

# --no-group: files take www-data from the setgid releases folder, so Nginx can read public/.
RELEASE="$(date -u +%Y%m%d%H%M%S)-$(git rev-parse --short=7 HEAD)"
rsync -az --no-group --chmod=Dg+s,ug+rwX,o-rwx -e "$SSH" \
    --exclude=/.git --exclude=/node_modules --exclude=/tests --exclude=/storage \
    --exclude=/.env --exclude=/public/hot --exclude=/public/storage \
    ./ "$HOST:/var/www/ecommerce/releases/$RELEASE/"
$SSH "$HOST" "bash /var/www/ecommerce/releases/$RELEASE/deploy/activate.sh $RELEASE"
