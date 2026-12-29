FROM php:8.6-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev unzip \
    && docker-php-ext-configure mbstring --disable-mbregex \
    && docker-php-ext-install -j"$(nproc)" intl mbstring pdo_mysql \
    && a2enmod rewrite headers \
    && sed -ri 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
    && sed -ri 's#/var/www/html#/srv/anmeldung/public#' /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /srv/anmeldung/public>\n  AllowOverride All\n  Require all granted\n</Directory>\n' \
        > /etc/apache2/conf-enabled/anmeldung.conf \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /srv/anmeldung
