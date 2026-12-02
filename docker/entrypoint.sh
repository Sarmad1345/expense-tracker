#!/bin/sh
set -e

cd /var/www/html

PORT="${PORT:-10000}"
echo "[entrypoint] Starting on port ${PORT} (APP_ENV=${APP_ENV:-production})"

if [ -z "${APP_KEY}" ]; then
    echo "[entrypoint] ERROR: APP_KEY is not set. Run 'php artisan key:generate --show' locally and add it in Render > Environment." >&2
    exit 1
fi

# nginx: fill in the port Render gives us
sed "s/__PORT__/${PORT}/g" /etc/nginx/nginx.conf.template > /etc/nginx/nginx.conf

# Writable dirs for php-fpm (www-data)
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Laravel caches (built at runtime so they include Render's env vars)
php artisan config:clear >/dev/null 2>&1 || true
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Database migrations (retry a few times: Neon may need a moment to wake up)
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    n=0
    until php artisan migrate --force; do
        n=$((n + 1))
        if [ "$n" -ge 5 ]; then
            echo "[entrypoint] ERROR: migrations failed after $n attempts. Check DB_URL (use ?sslmode=require)." >&2
            exit 1
        fi
        echo "[entrypoint] migrate failed, retrying in 5s ($n/5)..." >&2
        sleep 5
    done
fi

# Caches were built as root; make sure php-fpm can read/write them
chown -R www-data:www-data storage bootstrap/cache

# Start php-fpm in the background, nginx in the foreground.
# If either process exits, stop the container so Render restarts it.
php-fpm &
FPM_PID=$!

nginx -g 'daemon off;' &
NGINX_PID=$!

trap 'kill -TERM $FPM_PID $NGINX_PID 2>/dev/null; wait' TERM INT

while kill -0 "$FPM_PID" 2>/dev/null && kill -0 "$NGINX_PID" 2>/dev/null; do
    sleep 2
done

echo "[entrypoint] A process exited, shutting down." >&2
kill -TERM "$FPM_PID" "$NGINX_PID" 2>/dev/null || true
wait
exit 1
