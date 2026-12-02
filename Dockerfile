FROM php:8.2-fpm-alpine

RUN docker-php-ext-install pdo pdo_mysql mysqli opcache

WORKDIR /var/www/html
RUN chown -R www-data:www-data /var/www/html

EXPOSE 9000