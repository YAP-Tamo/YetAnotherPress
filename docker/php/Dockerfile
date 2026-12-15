FROM php:8-fpm

COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    curl \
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
    pcntl

WORKDIR /var/www/html
