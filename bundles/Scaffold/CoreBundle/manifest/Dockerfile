# PHP image for the app stage: the production base by default. For development and CI build with
#   --build-arg PHP_IMAGE=chrisshennan/scaffold-php:8.5-dev
# See https://hub.docker.com/r/chrisshennan/scaffold-php
ARG PHP_IMAGE=chrisshennan/scaffold-php:8.5

FROM composer AS composer

ARG COMPOSER_ARG="--no-dev --optimize-autoloader --ignore-platform-reqs --no-scripts"

COPY composer.* /app/

# Copy the bundles directory to the composer stage as it's a local path repository
# (not needed once scaffold/core-bundle is installed from Packagist)
COPY bundles /app/bundles

RUN composer install $COMPOSER_ARG

FROM ${PHP_IMAGE} AS app

ENV APP_ENV=prod

COPY config/deploy/php/scaffold-custom.ini /usr/local/etc/php/conf.d/scaffold-custom.ini

COPY . /app/
COPY --from=composer /app/vendor /app/vendor

RUN mkdir --parents var/cache
RUN mkdir --parents var/log

RUN ./bin/console cache:clear --no-warmup

RUN HTTPDUSER=`ps axo user,comm | grep -E '[a]pache|[h]ttpd|[_]www|[w]ww-data|[n]ginx' | grep -v root | head -1 | cut -d\\  -f1` && \
    setfacl -R -m u:"$HTTPDUSER":rwX -m u:`whoami`:rwX var/cache var/log && \
    setfacl -dR -m u:"$HTTPDUSER":rwX -m u:`whoami`:rwX var/cache var/log

RUN ./bin/console assets:install public
RUN ./bin/console importmap:install

RUN ./bin/console tailwind:build --minify
RUN ./bin/console asset-map:compile

# Caddy with Brotli. See https://hub.docker.com/r/chrisshennan/scaffold-caddy
# Projects needing wildcard certificates (e.g. one subdomain per user) can use the Route 53 DNS variant instead:
#   FROM chrisshennan/scaffold-caddy:2.11.7-route53 AS app-caddy
FROM chrisshennan/scaffold-caddy:2.11.7 AS app-caddy

COPY ./config/deploy/caddy /etc/caddy
COPY --from=app /app/public/ /app/public/

FROM app-caddy AS app-caddy-dev
COPY ./config/docker/caddy /etc/caddy
