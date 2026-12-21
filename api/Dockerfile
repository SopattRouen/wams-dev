FROM php:8.3-fpm

ENV PHP_OPCACHE_ENABLE=1
ENV PHP_OPCACHE_ENABLE_CLI=0
ENV PHP_OPCACHE_VALIDATE_TIMESTAMPS=0
ENV PHP_OPCACHE_REVALIDATE_FREQ=0

RUN apt-get update && apt-get install -y \
    unzip \
    libpq-dev \
    libcurl4-gnutls-dev \
    nginx \
    libonig-dev \
    libmagickwand-dev \
    libzip-dev \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-configure gd --with-freetype --with-jpeg

RUN docker-php-ext-install \
    pdo \
    pdo_pgsql \
    pgsql \
    bcmath \
    curl \
    opcache \
    mbstring \
    zip \
    gd

RUN pecl install imagick && docker-php-ext-enable imagick

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Change www-data's IDs before any files are given to it,
# so the ownership set below matches the final IDs.
RUN groupmod --gid 1001 www-data && usermod --uid 1000 --gid 1001 www-data

COPY ./docker/php/php.ini /usr/local/etc/php/php.ini
COPY ./docker/php/php-fpm.conf /usr/local/etc/php-fpm.d/www.conf
COPY ./docker/nginx/nginx.conf /etc/nginx/nginx.conf
COPY ./docker/nginx-status /usr/share/nginx/html
COPY ./docker/entrypoint.sh /etc/entrypoint.sh

WORKDIR /var/www

# Install PHP packages at build time (vendor/ is in .dockerignore).
# Copying only the composer files first lets Docker cache this layer.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress --prefer-dist

COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

# Default settings; real values come from environment variables
# (docker run -e / docker-compose), which take priority over .env.
RUN [ -f .env ] || cp .env.example .env

RUN mkdir -p storage/app/public storage/logs \
        storage/framework/cache/data storage/framework/sessions storage/framework/views \
        bootstrap/cache \
    && chown -R www-data:www-data /var/www \
    && chmod -R 775 storage bootstrap/cache \
    && chmod 755 /etc/entrypoint.sh

EXPOSE 80

ENTRYPOINT [ "/etc/entrypoint.sh" ]
