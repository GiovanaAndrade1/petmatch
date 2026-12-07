FROM php:8.3-apache
RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install pdo_mysql mbstring \
    && rm -rf /var/lib/apt/lists/*
COPY . /var/www/html/
RUN rm -rf /var/www/html/banco /var/www/html/docs \
    /var/www/html/config.example.php /var/www/html/config.local.php
