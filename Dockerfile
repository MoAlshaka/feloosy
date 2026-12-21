# فُلوسي / Feloosy - production image for Wasmer Edge (or any Docker host).
#
# Same shape as waqtak: PHP CLI, the built-in server pointed at public/, and the
# platform's PORT. Migrations run on start and again as a pre-deployment job in
# app.yaml, so a fresh database is up to date before traffic arrives.
FROM php:8.3-cli

RUN apt-get update && apt-get install -y \
        git unzip libzip-dev libicu-dev libonig-dev libpq-dev \
    && docker-php-ext-install pdo_pgsql pdo_mysql mbstring intl zip bcmath opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Dependencies first, so a code change does not reinstall them.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY . .

RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 8080

# php -S is single threaded; for this app's traffic that is fine and it keeps the
# image identical to the one already proven on Wasmer.
CMD ["sh", "-c", "php artisan migrate --force && php -S 0.0.0.0:${PORT:-8080} -t public"]
