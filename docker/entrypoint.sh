#!/bin/sh
set -e

if [ ! -f .env ] && [ -f .env.example ]; then
    cp .env.example .env
fi

case "$APP_KEY" in
    base64:*) ;;
    *)
        GENERATED_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
        export APP_KEY="$GENERATED_KEY"
        if [ -f .env ]; then
            sed -i "s|^APP_KEY=.*|APP_KEY=${GENERATED_KEY}|" .env
        fi
        ;;
esac

for var in APP_ENV APP_DEBUG LOG_CHANNEL SESSION_DRIVER CACHE_STORE DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD; do
    eval val="\$$var"
    if [ -n "$val" ] && [ -f .env ]; then
        if grep -q "^${var}=" .env; then
            sed -i "s|^${var}=.*|${var}=${val}|" .env
        else
            echo "${var}=${val}" >> .env
        fi
    fi
done

if [ "$DB_CONNECTION" = "mysql" ]; then
    echo "Menunggu koneksi MySQL di ${DB_HOST}:${DB_PORT}..."
    until php -r "new PDO('mysql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'));" 2>/dev/null; do
        sleep 2
    done
    echo "MySQL siap! Menjalankan migrasi dan seeder..."
    php artisan migrate --force
    php artisan db:seed --force || true
fi

php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

exec "$@"
