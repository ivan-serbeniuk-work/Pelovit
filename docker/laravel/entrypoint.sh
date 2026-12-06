#!/bin/sh
set -e

# Wait until the database accepts connections
echo "Waiting for database at ${DB_HOST}:${DB_PORT}..."
until php -r "new PDO('mysql:host='.getenv('DB_HOST').';port='.getenv('DB_PORT'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'));" 2>/dev/null; do
    sleep 2
done
echo "Database is up."

# Make sure storage is writable and linked (volumes may reset ownership).
# public/videos — свіжий том, який монтується від root; тека мала, тож
# recursive chown тут дешевий (на відміну від public/images).
mkdir -p public/videos public/images/videos || true
chown -R www-data:www-data storage bootstrap/cache public/videos || true
chown www-data:www-data public/images public/images/videos || true
php artisan storage:link || true

# Нові статичні картинки з репозиторію (див. Dockerfile) — у том. -n: файли,
# які вже є в томі (зокрема завантажені через адмінку), не чіпаємо.
if [ -d /opt/bundled-images ]; then
    cp -rn /opt/bundled-images/. public/images/ 2>/dev/null || true
fi

# Run migrations, then cache config/routes/views for production
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec "$@"
