# Base images are pinned by multi-arch digest (checked 2026-12-27: PHP 8.4.29).
FROM composer:2@sha256:e9b7acaf51666397cca0df2e570b7e1bf01a3bb8154737244025b6e215baaa0e AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist
COPY app app
RUN composer dump-autoload --no-dev --classmap-authoritative

FROM php:8.4-apache@sha256:1811802e779f3f1926156ff8d1b299437cc161cd8272c2db0144bb79273fcff9
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && echo 'expose_php=Off' > "$PHP_INI_DIR/conf.d/pda.ini" \
    && install -d -o www-data -g www-data /data
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/ports.conf /etc/apache2/ports.conf
WORKDIR /app
COPY --from=vendor /app/vendor vendor
COPY app app
COPY bin/migrate bin/catalog bin/healthcheck bin/export bin/import bin/
COPY config config
COPY courses courses
COPY database database
COPY public public
COPY templates templates
COPY docker/entrypoint.sh /usr/local/bin/pda-entrypoint
RUN chmod 0755 /usr/local/bin/pda-entrypoint && chmod -R a+rX /app
ENV PDA_STORAGE_DIR=/data PDA_CACHE_DIR=/tmp/pda-cache PDA_LOG_PATH=php://stderr PDA_WORKSPACE_DIR=/workspace
USER www-data
EXPOSE 8080
ENTRYPOINT ["pda-entrypoint"]
CMD ["apache2-foreground"]
