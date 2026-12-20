#!/usr/bin/env bash
#
# Runs the demo shop at ecommerce.syahmilab.my on the shared syahmilab droplet,
# next to syahmilab, checkgaji, gtrburger and birdtour. Safe to run again.
#
# It only ADDS: a system user, a MariaDB database and user, a PHP-FPM pool, an
# Nginx site, a header snippet, a cron file and /var/www/ecommerce. Nothing of
# the other sites is edited. If the new Nginx config fails `nginx -t`, the new
# site is removed again before anything is reloaded.
#
# Needs php8.3-gd (image uploads). Usage, from your machine:
#   scp deploy/cohost.sh root@SERVER:/root/ecommerce-cohost.sh
#   ssh root@SERVER "DEPLOY_PUBKEY='$(cat ~/.ssh/id_ed25519_ecommerce_deploy.pub)' bash /root/ecommerce-cohost.sh"

set -euo pipefail

DOMAIN="${DOMAIN:-ecommerce.syahmilab.my}"
APP_USER="ecommerce"
APP_DIR="/var/www/ecommerce"
DB_NAME="ecommerce"
PHP_VERSION="8.3"
SOCKET="/run/php/php${PHP_VERSION}-fpm-ecommerce.sock"
SITE="/etc/nginx/sites-available/ecommerce"
: "${DEPLOY_PUBKEY:?Set DEPLOY_PUBKEY to the deploy public key}"

log() { printf '\n==> %s\n' "$*"; }

[ "$(id -u)" -eq 0 ] || { echo "Run as root." >&2; exit 1; }
php -m | grep -qx gd || { echo "Install php${PHP_VERSION}-gd first." >&2; exit 1; }

log "System user ${APP_USER} (runs the app and receives deploys)"
id "$APP_USER" >/dev/null 2>&1 || adduser --disabled-password --gecos "" "$APP_USER"
install -d -m 700 -o "$APP_USER" -g "$APP_USER" "/home/$APP_USER/.ssh"
AUTH_KEYS="/home/$APP_USER/.ssh/authorized_keys"
touch "$AUTH_KEYS"
grep -qF "$DEPLOY_PUBKEY" "$AUTH_KEYS" || echo "$DEPLOY_PUBKEY" >> "$AUTH_KEYS"
chown "$APP_USER:$APP_USER" "$AUTH_KEYS"
chmod 600 "$AUTH_KEYS"

echo "$APP_USER ALL=(root) NOPASSWD: /usr/bin/systemctl reload php${PHP_VERSION}-fpm" > /etc/sudoers.d/ecommerce-deploy
chmod 440 /etc/sudoers.d/ecommerce-deploy
visudo -cq

log "App directories (group www-data so Nginx can read public files; others get nothing)"
install -d -o "$APP_USER" -g www-data -m 2750 "$APP_DIR" "$APP_DIR/releases" "$APP_DIR/shared"
install -d -o root -g root -m 700 "$APP_DIR/backups"
for dir in app/public framework/cache/data framework/sessions framework/views logs; do
    install -d -o "$APP_USER" -g www-data -m 2770 "$APP_DIR/shared/storage/$dir"
done
# install -d leaves the parent folders (storage, storage/app, ...) owned by root.
chown -R "$APP_USER:www-data" "$APP_DIR/shared/storage"
find "$APP_DIR/shared/storage" -type d -exec chmod 2770 {} +

ENV_FILE="$APP_DIR/shared/.env"
if [ ! -f "$ENV_FILE" ]; then
    log "MariaDB database ${DB_NAME} and .env (password generated here, never printed)"
    DB_PASS="$(openssl rand -hex 24)"
    mariadb <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${APP_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${APP_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${APP_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL
    install -o "$APP_USER" -g "$APP_USER" -m 600 /dev/null "$ENV_FILE"
    cat > "$ENV_FILE" <<EOF
APP_NAME=GaMaWorks
APP_ENV=production
APP_KEY=base64:$(openssl rand -base64 32)
APP_DEBUG=false
APP_URL=https://${DOMAIN}

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US
APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=daily
LOG_LEVEL=warning

STORE_MODE=demo
TRUSTED_PROXIES=

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=${DB_NAME}
DB_USERNAME=${APP_USER}
DB_PASSWORD=${DB_PASS}

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
CACHE_STORE=database

MAIL_MAILER=log
MAIL_FROM_ADDRESS="hello@${DOMAIN}"
MAIL_FROM_NAME="\${APP_NAME}"

VITE_APP_NAME="\${APP_NAME}"
EOF
fi

log "PHP-FPM pool (own user, on demand: no memory used while nobody visits)"
cat > "/etc/php/${PHP_VERSION}/fpm/pool.d/ecommerce.conf" <<EOF
[ecommerce]
user = ${APP_USER}
group = ${APP_USER}
listen = ${SOCKET}
listen.owner = www-data
listen.group = www-data
pm = ondemand
pm.max_children = 2
pm.process_idle_timeout = 20s
pm.max_requests = 500
; GD needs room to resize large product photos.
php_admin_value[memory_limit] = 256M
; A product takes up to 10 images of 5 MB each.
php_admin_value[upload_max_filesize] = 5M
php_admin_value[post_max_size] = 52M
php_admin_value[max_file_uploads] = 10
EOF
php-fpm${PHP_VERSION} -t
systemctl reload "php${PHP_VERSION}-fpm"

log "Security headers for this site"
cat > /etc/nginx/snippets/ecommerce-security-headers.conf <<'HEADERS'
add_header X-Frame-Options "SAMEORIGIN" always;
add_header X-Content-Type-Options "nosniff" always;
add_header Referrer-Policy "strict-origin-when-cross-origin" always;
add_header Strict-Transport-Security "max-age=31536000" always;
add_header Content-Security-Policy "frame-ancestors 'self'; base-uri 'self'; object-src 'none'" always;
HEADERS

log "Nginx site ${DOMAIN}"
FRESH_SITE=0
if [ ! -f "$SITE" ]; then
    FRESH_SITE=1
    cat > "$SITE" <<EOF
server {
    listen 80;
    listen [::]:80;
    server_name ${DOMAIN};
    root ${APP_DIR}/current/public;
    index index.php;
    charset utf-8;
    client_max_body_size 52m;
    server_tokens off;

    include snippets/ecommerce-security-headers.conf;
    include snippets/error-pages.conf;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location /build/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        include snippets/ecommerce-security-headers.conf;
        try_files \$uri =404;
    }

    # Uploaded and bundled images: cache for a week.
    location ~* ^/(storage|images|brand|hairline)/ {
        expires 7d;
        access_log off;
        include snippets/ecommerce-security-headers.conf;
        try_files \$uri =404;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; try_files \$uri /index.php?\$query_string; }

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:${SOCKET};
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
        fastcgi_buffer_size 32k;
        fastcgi_buffers 16 16k;
        fastcgi_read_timeout 120s;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF
fi
ln -sf "$SITE" /etc/nginx/sites-enabled/ecommerce
if ! nginx -t; then
    echo "nginx -t failed; removing the new site, nothing was reloaded." >&2
    rm -f /etc/nginx/sites-enabled/ecommerce
    [ "$FRESH_SITE" -eq 1 ] && rm -f "$SITE"
    nginx -t
    exit 1
fi
systemctl reload nginx

log "HTTPS for ${DOMAIN} (own certificate)"
certbot --nginx -d "$DOMAIN" --redirect --non-interactive --agree-tos --keep-until-expiring
# The other sites listen on 443 with http2; a site on the same port without it makes Nginx warn.
sed -i -E 's/listen (\[::\]:)?443 ssl( ipv6only=on)?;/listen \1443 ssl http2\2;/' "$SITE"
nginx -t
systemctl reload nginx

log "Scheduler every minute (demo:prune removes demo shops after 24 hours) and a daily backup"
cat > /etc/cron.d/ecommerce <<EOF
* * * * * ${APP_USER} [ -d ${APP_DIR}/current ] && cd ${APP_DIR}/current && php artisan schedule:run >> /dev/null 2>&1
50 3 * * * root umask 077 && mariadb-dump --single-transaction ${DB_NAME} | gzip > ${APP_DIR}/backups/ecommerce-\$(date +\%F).sql.gz && find ${APP_DIR}/backups -name '*.sql.gz' -mtime +7 -delete
EOF
chmod 644 /etc/cron.d/ecommerce

log "Done"
systemctl is-active nginx "php${PHP_VERSION}-fpm" mariadb | paste -sd' '
free -m | awk 'NR==2 { print "Memory available: " $7 " MB" }'
