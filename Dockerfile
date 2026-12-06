# Render: PHP 8.2 + Apache. Baza je Neon (Postgres), naslov v spremenljivki DATABASE_URL.
FROM php:8.2-apache

RUN a2enmod rewrite \
 && apt-get update && apt-get install -y --no-install-recommends libpq-dev \
 && docker-php-ext-install pdo_pgsql pdo_mysql \
 && apt-get purge -y --auto-remove && rm -rf /var/lib/apt/lists/* \
 && sed -ri 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -ri 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf \
 && sed -ri '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
 && echo 'ServerName localhost' >> /etc/apache2/apache2.conf \
 && printf 'expose_php = Off\ndisplay_errors = Off\nlog_errors = On\nsession.cookie_httponly = 1\nsession.cookie_samesite = Lax\n' > /usr/local/etc/php/conf.d/app.ini

ENV PORT=10000
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html

EXPOSE 10000
