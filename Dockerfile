# The recipe of the production image: Apache + PHP 8.4 with frontend/ and backend/ inside.
# No password or key is in here: the application reads them from environment variables when it starts.
FROM php:8.4-apache

# pdo_mysql is not in the official image; Composer needs unzip. rewrite and headers are for .htaccess and apache.conf.
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers

# The hosting platform chooses the port and passes it in PORT, so Apache must not insist on 80.
ENV PORT=80
RUN sed -i 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-app.ini"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html

# Only the two Composer files first: Docker repeats a step only when its input changed, so a change in our own code
# does not download every package again.
COPY backend/composer.json backend/composer.lock backend/
RUN composer install --working-dir=backend --no-dev --no-interaction --optimize-autoloader

COPY .htaccess ./
COPY frontend/ frontend/
COPY backend/ backend/

# The template reads environment variables, so in the image it is the configuration. Apache runs as www-data, which
# must be able to write the logs.
RUN cp backend/config/config.example.php backend/config/config.php \
    && mkdir -p backend/logs \
    && chown www-data:www-data backend/logs

# Without JWT_SECRET the application would use the example secret from the public repository, and anyone could sign an
# admin token. Refusing to start is better than running like that.
CMD ["sh", "-c", ": \"${JWT_SECRET:?JWT_SECRET is not set}\" && exec apache2-foreground"]
