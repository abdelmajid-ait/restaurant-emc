FROM composer:2 AS composer
FROM php:8.3-apache-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install -j"$(nproc)" bcmath pdo_mysql \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && sed -i 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf
COPY --from=composer /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html
COPY composer.json composer.lock symfony.lock ./
# Les fixtures et PHPUnit font partie de la livraison de démonstration.
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --prefer-dist --no-interaction --no-progress --no-scripts --no-autoloader
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY . .
COPY .env.example .env
# Le répertoire 1777 de l'image Apache empêcherait www-data de suivre les liens .env créés par root.
RUN COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --optimize --no-scripts \
    && composer check-platform-reqs \
    && chown root:root . && chmod 755 . \
    && ln -s /run/restaurant/symfony.env .env.local \
    && ln -s /run/restaurant/symfony.env .env.test.local \
    && mkdir -p var .phpunit.cache \
    && chown www-data:www-data var .phpunit.cache

USER www-data
EXPOSE 8080
CMD ["sh", "docker/demarrer.sh"]
