# syntax=docker/dockerfile:1
#
# Production image for Vercel's Container Runtime (also runs anywhere Docker runs).
# Laravel is served by FrankenPHP (PHP + Caddy web server in one binary).
#
#   docker build -t driveschedule .
#   docker run -p 8080:80 -e APP_KEY=base64:... -e DATABASE_URL=postgresql://... driveschedule

FROM dunglas/frankenphp:1-php8.4-bookworm

# PHP extensions: Postgres (Neon) and MySQL drivers + what Laravel needs.
RUN install-php-extensions pdo_pgsql pdo_mysql intl zip bcmath opcache \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
ENV COMPOSER_ALLOW_SUPERUSER=1

# 1) Dependencies first (cached between builds when composer files don't change)
COPY composer.json composer.lock* ./
# Dev packages are included because the demo-data seeder uses Faker.
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader --no-progress

# 2) Application code
COPY . .
RUN composer dump-autoload --optimize \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && php artisan package:discover --ansi \
    && php artisan event:cache \
    && php artisan view:cache \
    && sed -i 's/\r$//' docker/start.sh && chmod +x docker/start.sh

COPY Caddyfile /etc/caddy/Caddyfile

# Production defaults (override any of them in Vercel → Settings → Environment Variables).
ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    LOG_LEVEL=info \
    DB_CONNECTION=pgsql \
    SESSION_DRIVER=database \
    SESSION_SECURE_COOKIE=true \
    CACHE_STORE=database \
    QUEUE_CONNECTION=sync \
    MAIL_MAILER=log \
    SEED_DEMO_DATA=true \
    BCRYPT_ROUNDS=12

# The base image gives the frankenphp binary extra file capabilities. Hosts that
# run containers with "no new privileges" (Render) then refuse to start it
# ("exec: frankenphp: Operation not permitted"). Copying the binary drops them.
RUN cp /usr/local/bin/frankenphp /tmp/frankenphp \
    && mv /tmp/frankenphp /usr/local/bin/frankenphp \
    && chmod 755 /usr/local/bin/frankenphp

EXPOSE 80
# Migrates the database, loads demo data on an empty database, then starts the server.
CMD ["/app/docker/start.sh"]
