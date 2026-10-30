ARG PHP_VERSION=8.5
FROM wordpress:php${PHP_VERSION}-fpm AS wp

FROM serversideup/php:${PHP_VERSION}-fpm-nginx
ARG PHP_EXTENSIONS="bcmath exif gd imagick intl mysqli zip opcache"

USER root
RUN install-php-extensions ${PHP_EXTENSIONS}
COPY --from=wp --chown=www-data:www-data /usr/src/wordpress/ /var/www/html/
COPY wp-config.php /var/www/wp-config.php
USER www-data
