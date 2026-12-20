FROM php:8.3-apache

RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install pdo_mysql mysqli mbstring \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY app /var/www/app
COPY public /var/www/html

RUN chown -R www-data:www-data /var/www/app /var/www/html \
    && printf 'display_errors=Off\nlog_errors=On\nerror_log=/proc/self/fd/2\ndate.timezone=Europe/Moscow\n' > /usr/local/etc/php/conf.d/app.ini

WORKDIR /var/www/html
EXPOSE 80
