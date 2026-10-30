ARG PHP_VERSION=8.4
FROM wordpress:6-php${PHP_VERSION}-fpm AS wp

FROM serversideup/php:${PHP_VERSION}-fpm-nginx
ARG PHP_EXTENSIONS="gd intl zip exif imagick bcmath mysqli redis"

USER root
RUN install-php-extensions ${PHP_EXTENSIONS}
COPY --from=wp --chown=www-data:www-data /usr/src/wordpress/ /var/www/html/
USER www-data
