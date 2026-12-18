FROM php:8.2-apache

RUN docker-php-ext-install -j"$(nproc)" mysqli pdo_mysql \
    && a2enmod rewrite

COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html

CMD ["sh", "-c", "sed -i \"s/80/${PORT:-80}/g\" /etc/apache2/ports.conf /etc/apache2/sites-enabled/*.conf && exec apache2-foreground"]
