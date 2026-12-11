#!/bin/bash
# Cập nhật code mới nhất trên VM:  sudo bash /var/www/mini-ats/deploy/vm/update.sh
# Chỉ kéo code; thay đổi schema phải chạy migration thủ công (database/migrations/).
set -euo pipefail
APP_DIR=/var/www/mini-ats
BRANCH="$(git -C "$APP_DIR" rev-parse --abbrev-ref HEAD)"

git -C "$APP_DIR" fetch origin "$BRANCH"
git -C "$APP_DIR" reset --hard "origin/$BRANCH"
chown -R root:root "$APP_DIR"
chown root:www-data "$APP_DIR/.env"
chmod 640 "$APP_DIR/.env"

PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
# Reload PHP-FPM để OPcache nạp lại file vừa đổi.
systemctl reload "php${PHP_VER}-fpm"
echo "Đã cập nhật lên $(git -C "$APP_DIR" log --oneline -1)"
