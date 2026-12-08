# Image de production du site Action Covid Long (Laravel + Statamic Solo, sans base de données).
# Adapté du squelette DevMeb/laravel-socle. Toutes les images sont figées sur une version précise.

# ── Stage 1 : Build des assets Vite ──
FROM node:22.23.4-alpine AS vite_builder
WORKDIR /app
COPY package*.json vite.config.* ./
COPY resources ./resources
COPY public ./public
RUN npm ci && npm run build

# ── Stage 2 : Base PHP-FPM ──
FROM php:8.4.27-fpm-alpine AS base
# PHP2Shell (CVE-2026-109618 / CVE-2026-109619) : le build échoue sous 8.4.27
RUN php -r 'exit(version_compare(PHP_VERSION, "8.4.27", ">=") ? 0 : 1);'
# gd (WebP) : redimensionnement des images par Glide ; exif : orientation des photos
RUN apk add --no-cache git curl zip unzip libpng-dev libjpeg-turbo-dev libwebp-dev freetype-dev icu-dev libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install bcmath opcache gd intl exif zip
COPY --from=composer:2.11.2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html

# ── Stage 3 : Image PHP-FPM de production (service app) ──
FROM base AS production
# PDF jusqu'à 20 Mo (SPEC §4.7) ; photos lourdes redimensionnées par Glide
RUN { echo "expose_php = Off"; echo "upload_max_filesize = 25M"; echo "post_max_size = 26M"; echo "memory_limit = 256M"; } \
        > /usr/local/etc/php/conf.d/site.ini
COPY . .
COPY --from=vite_builder /app/public/build ./public/build
# post-autoload-dump publie aussi les fichiers du panneau Statamic (public/vendor/statamic).
# Pas de .env au build : cache et session en mémoire (sinon Laravel chercherait une base).
RUN CACHE_STORE=array SESSION_DRIVER=array composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
# Dossiers de contenu (montés en volumes en production) : présents et accessibles à PHP-FPM.
# Au premier montage d'un volume vide, Docker y recopie ce contenu initial.
RUN mkdir -p users public/assets/images public/assets/documents storage/forms \
    && chown -R www-data:www-data storage bootstrap/cache content users public/assets \
    && chmod -R 775 storage bootstrap/cache

# ── Stage 4 : Nginx (sert les fichiers statiques, relaie le PHP au FPM) ──
FROM nginx:1.30.6-alpine AS nginx
RUN mkdir -p /var/www/html/public
COPY docker/nginx/default.prod.conf /etc/nginx/conf.d/default.conf
COPY --from=production /var/www/html/public /var/www/html/public
