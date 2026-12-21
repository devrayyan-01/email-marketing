FROM composer:2 AS composer
FROM postgres:16-bookworm AS pgclient
FROM axllent/mailpit:v1.27.8 AS preview
FROM node:22-bookworm-slim AS assets
WORKDIR /build/editor-assets
COPY editor-assets/package*.json ./
RUN npm ci --no-audit --no-fund
COPY editor-assets/build.mjs .
RUN npm run build
WORKDIR /build/resources/live
COPY resources/live/package*.json ./
RUN npm ci --no-audit --no-fund
COPY resources/live/*.js ./
RUN npm run build && cp node_modules/laravel-echo/LICENSE.md ../../public/js/laravel-echo-LICENSE.txt \
    && cp node_modules/pusher-js/LICENCE ../../public/js/pusher-LICENSE.txt \
    && cp node_modules/morphdom/LICENSE ../../public/js/morphdom-LICENSE.txt
FROM php:8.4-apache-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends git unzip libpq-dev libzip-dev libpng-dev libjpeg62-turbo-dev libwebp-dev libxml2-dev libonig-dev libicu-dev curl \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j4 pdo_pgsql zip gd pcntl bcmath intl sockets \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite headers \
    && sed -i 's|/var/www/html|/var/www/html/public|g' /etc/apache2/sites-available/000-default.conf \
    && printf '\nServerName localhost\nSetEnvIf X-Forwarded-Proto "^https$" HTTPS=on\n' >> /etc/apache2/apache2.conf
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY composer.* ./
RUN composer install --prefer-dist --no-dev --no-scripts --no-autoloader --no-interaction
RUN apt-get update && apt-get install -y --no-install-recommends supervisor liblz4-1 libzstd1 \
    && rm -rf /var/lib/apt/lists/*
COPY --from=pgclient /usr/lib/postgresql/16/bin/pg_dump /usr/local/bin/pg_dump
COPY --from=preview /mailpit /usr/local/bin/mailpit
RUN pg_dump --version && mailpit version
COPY . .
COPY infra/supervisord.conf /etc/supervisor/supervisord.conf
RUN git apply infra/sendportal-table-size.patch infra/sendportal-newsletter.patch \
    && composer dump-autoload --no-dev --optimize \
    && php artisan vendor:publish --provider='Sendportal\Base\SendportalBaseServiceProvider' --force \
    && sed -i 's|https://cdn.jsdelivr.net/npm/summernote@0.8.16/dist/|/vendor/email-editor/|g' resources/views/vendor/sendportal/layouts/partials/summernote.blade.php \
    && chown -R www-data:www-data storage bootstrap/cache
COPY resources/views/vendor/sendportal/layouts/partials/pagination.blade.php resources/views/vendor/sendportal/layouts/partials/pagination.blade.php
COPY resources/views/vendor/sendportal/layouts/partials/favicons.blade.php resources/views/vendor/sendportal/layouts/partials/favicons.blade.php
COPY resources/views/vendor/sendportal/messages/ resources/views/vendor/sendportal/messages/
COPY resources/views/vendor/sendportal/layouts/app.blade.php resources/views/vendor/sendportal/layouts/app.blade.php
COPY resources/views/vendor/sendportal/dashboard/index.blade.php resources/views/vendor/sendportal/dashboard/index.blade.php
COPY resources/views/vendor/sendportal/campaigns/index.blade.php resources/views/vendor/sendportal/campaigns/index.blade.php
COPY resources/views/vendor/sendportal/campaigns/preview.blade.php resources/views/vendor/sendportal/campaigns/preview.blade.php
COPY resources/views/vendor/sendportal/campaigns/reports/index.blade.php resources/views/vendor/sendportal/campaigns/reports/index.blade.php
COPY resources/views/vendor/sendportal/campaigns/reports/recipients.blade.php resources/views/vendor/sendportal/campaigns/reports/recipients.blade.php
COPY resources/views/vendor/sendportal/templates/partials/grid.blade.php resources/views/vendor/sendportal/templates/partials/grid.blade.php
COPY resources/views/vendor/sendportal/templates/index.blade.php resources/views/vendor/sendportal/templates/index.blade.php
COPY resources/views/vendor/sendportal/tags/index.blade.php resources/views/vendor/sendportal/tags/index.blade.php
COPY resources/views/vendor/sendportal/subscribers/ resources/views/vendor/sendportal/subscribers/
COPY --from=assets /build/public/ public/
CMD ["sh", "infra/backend-start.sh"]
