FROM php:8.2-apache

RUN apt-get update && \
    apt-get install -y --no-install-recommends libonig-dev && \
    docker-php-ext-install pdo pdo_mysql mbstring && \
    apt-get purge -y --auto-remove -o APT::AutoRemove::RecommendsImportant=false && \
    apt-get clean && \
    rm -rf /var/lib/apt/lists/*

RUN a2enmod rewrite && \
    echo 'AddDefaultCharset UTF-8' >> /etc/apache2/apache2.conf

WORKDIR /var/www/html

