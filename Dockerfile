FROM php:8.5.13-apache

# Update apt index
RUN apt-get update

# Install ext zip
RUN apt-get install -y zip && \
    apt-get install -y libzip-dev && \
    docker-php-ext-install zip

# Clean apt index
RUN apt-get clean

COPY --from=composer:2.2.33 /usr/bin/composer /usr/local/bin/composer

RUN \
    a2enmod rewrite && \
    echo 'Listen 8080' > /etc/apache2/ports.conf
COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf

COPY docker/php/php.ini /usr/local/etc/php/conf.d/99.production.ini

USER www-data

WORKDIR /var/www/html

COPY --chown=www-data:www-data composer.json composer.lock ./

RUN composer install

COPY --chown=www-data:www-data . .

RUN chmod -R a+rwX var

EXPOSE 8080
