FROM php:8.5.12-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        curl libfreetype6-dev libicu-dev libjpeg62-turbo-dev libpng-dev libwebp-dev libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql gd intl zip \
    && a2enmod rewrite headers expires \
    && rm -rf /var/lib/apt/lists/*

ENV APACHE_DOCUMENT_ROOT=/var/www/app/public

COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/landundstand.ini
COPY docker/entrypoint.sh /usr/local/bin/landundstand-entrypoint
RUN chmod 0755 /usr/local/bin/landundstand-entrypoint

WORKDIR /var/www/app

RUN mkdir -p /var/www/app/storage/uploads \
    && chown -R www-data:www-data /var/www/app/storage

ENTRYPOINT ["landundstand-entrypoint"]
CMD ["apache2-foreground"]

