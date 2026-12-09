FROM php:8.3-apache

# Rozšíření PDO pro MySQL/MariaDB, mod_rewrite pro hezké URL a unzip pro Composer
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql \
    && a2enmod rewrite

# Composer (správa závislostí a autoloader)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Konfigurace Apache (DocumentRoot = public/) a PHP
COPY docker/php/vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php/php.ini /usr/local/etc/php/conf.d/app.ini
COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

WORKDIR /var/www/html

# Kód je součástí image, aplikace tak běží i bez připojeného adresáře
COPY . /var/www/html
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]
