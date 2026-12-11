#!/bin/sh
set -e

[ -f .env ] || cp .env.example .env
if [ -z "$APP_KEY" ] && ! grep -q '^APP_KEY=base64' .env; then
  php artisan key:generate --force
fi

# SQLite: tạo file nếu chưa có (bản demo trên Render dùng cách này).
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
  DB_FILE="${DB_DATABASE:-database/database.sqlite}"
  mkdir -p "$(dirname "$DB_FILE")"
  [ -f "$DB_FILE" ] || touch "$DB_FILE"
fi

# Chờ cơ sở dữ liệu sẵn sàng rồi tạo bảng; lần đầu nạp dữ liệu mẫu.
until php artisan migrate --force 2>/dev/null; do
  echo "Đang chờ cơ sở dữ liệu..."
  sleep 2
done

if [ "$SEED_DEMO" = "true" ] && [ "$(php artisan tinker --execute='echo \App\Models\Office::count();')" = "0" ]; then
  php artisan db:seed --force
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-4}"
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8000}"
