#!/bin/bash
# Cài Mini ATS lên VM Ubuntu 22.04/24.04 mới (Nginx + PHP-FPM + MySQL trên cùng máy).
#
#   sudo git clone -b <branch> https://github.com/<user>/mini-ats.git /var/www/mini-ats
#   sudo bash /var/www/mini-ats/deploy/vm/setup.sh
#
# Biến tuỳ chọn:
#   SERVER_NAME  domain hoặc DNS name của VM (vd mini-ats.southeastasia.cloudapp.azure.com); mặc định "_"
#   SEED_DEMO=1  nạp dữ liệu demo (tài khoản dùng chung mật khẩu Password123 – chỉ để demo)
#   EMAIL        email đăng ký Let's Encrypt; có cả EMAIL và SERVER_NAME thì tự cài HTTPS
set -euo pipefail

if [ "$(id -u)" -ne 0 ]; then
    echo "Hãy chạy bằng sudo." >&2
    exit 1
fi

SERVER_NAME="${SERVER_NAME:-_}"
SEED_DEMO="${SEED_DEMO:-0}"
EMAIL="${EMAIL:-}"
APP_DIR=/var/www/mini-ats
DATA_DIR=/var/lib/mini-ats
DB_NAME=mini_ats
DB_USER=mini_ats

echo "==> Tạo swap 2 GB (VM 1 GB RAM dễ thiếu bộ nhớ khi chạy MySQL)"
if ! swapon --show | grep -q /swapfile; then
    fallocate -l 2G /swapfile
    chmod 600 /swapfile
    mkswap /swapfile
    swapon /swapfile
    echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

echo "==> Cài Nginx, PHP, MySQL"
export DEBIAN_FRONTEND=noninteractive
apt-get update
apt-get install -y nginx mysql-server git unzip \
    php-fpm php-mysql php-mbstring php-cli
PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
PHP_SOCK="/run/php/php${PHP_VER}-fpm.sock"

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
install -m 644 "$SCRIPT_DIR/mysql.cnf" /etc/mysql/mysql.conf.d/zz-mini-ats.cnf
systemctl restart mysql

if [ ! -d "$APP_DIR/.git" ]; then
    echo "Chưa có mã nguồn ở $APP_DIR – clone repo vào đó trước (xem đầu file)." >&2
    exit 1
fi
# Nếu clone bằng URL có token (repo private), xóa token khỏi .git/config để không lộ trên VM.
git -C "$APP_DIR" remote set-url origin "$(git -C "$APP_DIR" remote get-url origin | sed -E 's#://[^@/]+@#://#')"

echo "==> Tạo database và tài khoản MySQL riêng cho ứng dụng"
ENV_FILE="$APP_DIR/.env"
DB_PASS=""
if [ -f "$ENV_FILE" ]; then
    # Chạy lại script: giữ mật khẩu cũ để không làm hỏng kết nối hiện có.
    DB_PASS="$(grep '^DB_PASS=' "$ENV_FILE" | cut -d= -f2- || true)"
fi
if [ -z "$DB_PASS" ]; then
    DB_PASS="$(openssl rand -hex 24)"
fi

NEW_DB=0
if ! mysql -N -e "SHOW DATABASES LIKE '$DB_NAME'" | grep -q "$DB_NAME"; then
    NEW_DB=1
    mysql < "$APP_DIR/database/schema.sql"
    if [ "$SEED_DEMO" = "1" ]; then
        mysql "$DB_NAME" < "$APP_DIR/database/seeds/demo.sql"
    fi
fi
mysql <<SQL
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
ALTER USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT SELECT, INSERT, UPDATE, DELETE ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost';
FLUSH PRIVILEGES;
SQL

echo "==> Ghi .env"
if [ "$SERVER_NAME" = "_" ]; then
    PUBLIC_IP="$(curl -s --max-time 5 https://api.ipify.org || echo localhost)"
    APP_URL="http://$PUBLIC_IP"
elif [ -n "$EMAIL" ]; then
    APP_URL="https://$SERVER_NAME"
else
    APP_URL="http://$SERVER_NAME"
fi
if [ ! -f "$ENV_FILE" ]; then
    cp "$APP_DIR/.env.example" "$ENV_FILE"
fi
set_env() {
    if grep -q "^$1=" "$ENV_FILE"; then
        sed -i "s#^$1=.*#$1=$2#" "$ENV_FILE"
    else
        echo "$1=$2" >> "$ENV_FILE"
    fi
}
set_env APP_ENV production
set_env APP_DEBUG false
set_env APP_URL "$APP_URL"
set_env DB_HOST 127.0.0.1
set_env DB_NAME "$DB_NAME"
set_env DB_USER "$DB_USER"
set_env DB_PASS "$DB_PASS"
set_env UPLOAD_PATH "$DATA_DIR/uploads"
set_env LOG_PATH "$DATA_DIR/logs"

echo "==> Phân quyền: mã nguồn chỉ đọc với www-data, chỉ thư mục dữ liệu được ghi"
mkdir -p "$DATA_DIR/uploads" "$DATA_DIR/logs"
chown -R root:root "$APP_DIR"
chown root:www-data "$ENV_FILE"
chmod 640 "$ENV_FILE"
chown -R www-data:www-data "$DATA_DIR"
chmod -R 750 "$DATA_DIR"

echo "==> Cấu hình PHP và Nginx"
install -m 644 "$SCRIPT_DIR/php.ini" "/etc/php/$PHP_VER/fpm/conf.d/99-mini-ats.ini"
sed -e "s#__SERVER_NAME__#$SERVER_NAME#" -e "s#__PHP_SOCK__#$PHP_SOCK#" \
    "$SCRIPT_DIR/nginx.conf" > /etc/nginx/sites-available/mini-ats
ln -sf /etc/nginx/sites-available/mini-ats /etc/nginx/sites-enabled/mini-ats
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl restart "php${PHP_VER}-fpm"
systemctl reload nginx

if [ -n "$EMAIL" ] && [ "$SERVER_NAME" != "_" ]; then
    echo "==> Cài HTTPS (Let's Encrypt)"
    apt-get install -y certbot python3-certbot-nginx
    certbot --nginx --non-interactive --agree-tos --redirect -m "$EMAIL" -d "$SERVER_NAME"
fi

echo
echo "Xong. Mở: $APP_URL"
if [ "$NEW_DB" = "1" ] && [ "$SEED_DEMO" = "1" ]; then
    echo "Đã nạp dữ liệu demo: đổi mật khẩu admin@example.com (Password123) ngay."
fi
