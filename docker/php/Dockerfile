FROM php:8.3-apache

# Rozšíření PDO pro MySQL/MariaDB a mod_rewrite pro hezké URL
RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite

# Konfigurace Apache (DocumentRoot = public/) a PHP
COPY docker/php/vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php/php.ini /usr/local/etc/php/conf.d/app.ini

WORKDIR /var/www/html

# Kód je součástí image, aplikace tak běží i bez připojeného adresáře
COPY . /var/www/html
