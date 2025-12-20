FROM php:8.2-fpm-alpine

RUN apk add --no-cache \
    sqlite \
    sqlite-dev \
    libzip-dev \
    zip \
    unzip \
    git \
    curl

RUN docker-php-ext-install pdo pdo_sqlite zip

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

RUN addgroup -g 1000 www && adduser -u 1000 -G www -s /bin/sh -D www

RUN mkdir -p /var/www/html/database && \
    chown -R www:www /var/www/html

USER www

WORKDIR /var/www/html

EXPOSE 9000

CMD ["php-fpm"]

