#!/bin/sh
# Container start-up (Vercel Container Runtime or any Docker host).
#  1. Create / update the database tables (safe to run on every start).
#  2. Load the demo accounts once, only if the database has no users yet
#     (turn off with SEED_DEMO_DATA=false).
#  3. Start the web server.

echo "[start] Running database migrations..."
php artisan migrate --force --no-interaction || echo "[start] WARNING: migrations failed, check DATABASE_URL."

if [ "${SEED_DEMO_DATA:-true}" = "true" ]; then
    php artisan app:seed-demo --no-interaction || echo "[start] WARNING: demo data could not be loaded."
fi

echo "[start] Starting FrankenPHP..."
exec frankenphp run --config /etc/caddy/Caddyfile
