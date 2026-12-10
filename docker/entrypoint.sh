#!/bin/sh
set -e

[ -f .env ] || cp .env.example .env
grep -q '^APP_KEY=base64' .env || php artisan key:generate --force

# Chờ MySQL sẵn sàng rồi tạo bảng; lần đầu nạp dữ liệu mẫu.
until php artisan migrate --force 2>/dev/null; do
  echo "Đang chờ cơ sở dữ liệu..."
  sleep 2
done

if [ "$SEED_DEMO" = "true" ] && [ "$(php artisan tinker --execute='echo \App\Models\Office::count();')" = "0" ]; then
  php artisan db:seed --force
fi

php artisan config:cache
php artisan view:cache

exec php artisan serve --host=0.0.0.0 --port=8000
