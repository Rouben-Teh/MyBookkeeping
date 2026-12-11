FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libcurl4-openssl-dev \
        libpq-dev \
        libsqlite3-dev \
    && docker-php-ext-install -j"$(nproc)" curl pdo_pgsql pdo_sqlite \
    && a2enmod rewrite \
    && sed -i 's/^Listen 80$/Listen 10000/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:10000>/' /etc/apache2/sites-available/000-default.conf \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY api.php db.php db_init.php llm_tools.php categories.php .htaccess ./
COPY database/ ./database/

EXPOSE 10000

CMD ["apache2-foreground"]
