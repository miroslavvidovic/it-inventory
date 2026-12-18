# IT inventar - PHP 8.3 + Apache
FROM php:8.3-apache

ENV TZ=Europe/Sarajevo \
    APACHE_DOCUMENT_ROOT=/var/www/html/webroot \
    COMPOSER_ALLOW_SUPERUSER=1

RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev libzip-dev libpng-dev libjpeg-dev libfreetype6-dev unzip git tzdata \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" intl pdo_mysql gd zip opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Prvo zavisnosti (keš sloja), pa kod
COPY composer.json ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist --no-autoloader

COPY . .
RUN cp config/app_local.docker.php config/app_local.php \
    && composer dump-autoload --no-dev --optimize \
    && mkdir -p tmp/cache/models tmp/cache/persistent tmp/cache/views tmp/sessions tmp/mpdf logs uploads \
    && chown -R www-data:www-data tmp logs uploads

EXPOSE 80
