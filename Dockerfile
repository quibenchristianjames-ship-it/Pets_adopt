FROM php:8.2-apache

RUN docker-php-ext-install -j"$(nproc)" mysqli pdo_mysql \
    && a2enmod rewrite \
    && chown -R www-data:www-data /var/www/html

COPY . /var/www/html/
