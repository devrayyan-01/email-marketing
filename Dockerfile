FROM composer:2 AS composer
FROM php:8.4-apache-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends git unzip libpq-dev libzip-dev libpng-dev libxml2-dev libonig-dev libicu-dev curl \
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
COPY . .
RUN composer dump-autoload --no-dev --optimize \
    && php artisan vendor:publish --provider='Sendportal\Base\SendportalBaseServiceProvider' --force \
    && chown -R www-data:www-data storage bootstrap/cache
