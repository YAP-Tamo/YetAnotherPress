# YetAnotherPress All-in-One Production Image
# PHP 8 FPM + Hardened Nginx + YetAnotherPress CMS baked in
FROM php:8.4-fpm

COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

RUN apt-get update && apt-get install -y --no-install-recommends \
    nginx \
    git \
    unzip \
    curl \
    mariadb-client \
    && rm -rf /var/lib/apt/lists/* \
    && install-php-extensions \
    pdo_mysql \
    mysqli \
    mbstring \
    bcmath \
    intl \
    gd \
    zip \
    exif \
    pcntl \
    opcache

WORKDIR /var/www/html

# Create clean Laravel base and overlay YetAnotherPress source
RUN composer create-project --no-interaction --prefer-dist laravel/laravel /var/www/html \
    && rm -f /var/www/html/.env /var/www/html/database/database.sqlite

COPY app/ /var/www/html/app/
COPY bootstrap/ /var/www/html/bootstrap/
COPY config/ /var/www/html/config/
COPY database/ /var/www/html/database/
COPY resources/ /var/www/html/resources/
COPY routes/ /var/www/html/routes/
COPY LICENSE /var/www/html/LICENSE

# Hardened PHP & Nginx configs
COPY docker/php.ini /usr/local/etc/php/conf.d/99-yetanotherpress.ini
COPY docker/nginx-allinone.conf /etc/nginx/sites-available/default
COPY docker/entrypoint.sh /usr/local/bin/yetanotherpress-entrypoint.sh

RUN chmod +x /usr/local/bin/yetanotherpress-entrypoint.sh \
    && rm -f /etc/nginx/sites-enabled/default \
    && ln -s /etc/nginx/sites-available/default /etc/nginx/sites-enabled/default \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/yetanotherpress-entrypoint.sh"]
