#!/bin/sh
set -e

cd /var/www/html

if [ -z "$APP_KEY" ]; then
    echo "ERROR: APP_KEY is not set. Generate one with:" >&2
    echo '  echo "base64:$(openssl rand -base64 32)"' >&2
    exit 1
fi

# Volumes mounted over storage/ start empty — recreate the expected layout.
mkdir -p storage/app/backups storage/framework/cache storage/framework/sessions storage/framework/views storage/logs

if [ "$DB_CONNECTION" = "mysql" ]; then
    echo "Waiting for database at ${DB_HOST}:${DB_PORT:-3306}..."
    i=0
    until php -r 'try { new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT") ?: 3306), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); } catch (Throwable $e) { exit(1); }'; do
        i=$((i + 1))
        if [ "$i" -ge 60 ]; then
            echo "ERROR: database not reachable after 120s" >&2
            exit 1
        fi
        sleep 2
    done
fi

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force
fi

# Creates the first administrator if that email doesn't exist yet (never
# overwrites an existing account). See ADMIN_* in .env.docker.example.
if [ -n "${ADMIN_EMAIL:-}" ] && [ -n "${ADMIN_PASSWORD:-}" ]; then
    php artisan db:seed --force
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

# Artisan ran as root above; hand everything writable back to PHP-FPM's user.
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
