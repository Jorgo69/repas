# @ Author: Ibra Le Jorgo
# @ Create Time: Mardi 29 Décembre 2026
# @ Description: Image de l'API. Cible « dev » pour le poste et la CI, cible « prod » pour la mise en ligne.
#   La version corrective de PHP est épinglée : jamais une version flottante.
# @ Modified by: Ibra Le Jorgo
# @ Email: ibralejorgo@gmail.com
# @ Modified time: Mercredi 30 Décembre 2026 01:39
ARG PHP_IMAGE=serversideup/php:8.5.12-fpm-nginx

# Base commune : extensions PHP et libvips, qui nettoie et allège les photos
FROM ${PHP_IMAGE} AS base
USER root
RUN install-php-extensions intl bcmath ffi
RUN apt-get update \
    && apt-get install -y --no-install-recommends libvips42t64 \
    && rm -rf /var/lib/apt/lists/* \
    && echo "ffi.enable=true" > /usr/local/etc/php/conf.d/zz-ffi.ini
# Sauvegardes : mêmes outils que la base, version 17
RUN apt-get update \
    && apt-get install -y --no-install-recommends postgresql-client-17 \
    && rm -rf /var/lib/apt/lists/*
ENV NGINX_WEBROOT=/var/www/html/public AUTORUN_ENABLED=false SHOW_WELCOME_MESSAGE=false
WORKDIR /var/www/html

# Développement : le code du poste est monté, avec l'identifiant de l'utilisateur du poste
FROM base AS dev
ARG UID=1000
ARG GID=1000
RUN install-php-extensions pcov \
    && docker-php-serversideup-set-id www-data ${UID}:${GID} \
    && docker-php-serversideup-set-file-permissions --owner ${UID}:${GID}
USER www-data

# Production : dépendances sans outils de développement, code copié dans l'image
FROM base AS prod
ENV PHP_OPCACHE_ENABLE=1
COPY --chown=www-data:www-data . .
USER www-data
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --classmap-authoritative
