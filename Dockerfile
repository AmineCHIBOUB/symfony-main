# Image de production : une seule machine, base SQLite ou MySQL selon DATABASE_URL
FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libicu-dev libzip-dev \
    && docker-php-ext-install intl pdo_mysql zip opcache \
    && a2enmod headers \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY config/vhosts/vhosts.conf /etc/apache2/sites-enabled/000-default.conf
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'variables_order=EGPCS\nexpose_php=Off\nopcache.memory_consumption=128\n' > "$PHP_INI_DIR/conf.d/youmusic.ini"

ENV APP_ENV=prod DATABASE_URL=sqlite:////var/www/var/data.db
WORKDIR /var/www
COPY app/ ./
# le secret du site vient de l'hébergeur ; celui-ci ne sert qu'à la construction
RUN APP_SECRET=construction COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && APP_SECRET=construction php bin/console asset-map:compile \
    && chown -R www-data:www-data var

COPY config/demarrer.sh /usr/local/bin/demarrer
RUN chmod +x /usr/local/bin/demarrer
EXPOSE 8080
CMD ["demarrer"]
