FROM php:8.4-fpm-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    pkg-config \
    libssl-dev \
    libzip-dev \
    libicu-dev \
    && docker-php-ext-install -j"$(nproc)" zip intl bcmath \
    && pecl install mongodb pcov \
    && docker-php-ext-enable mongodb pcov \
    && rm -rf /var/lib/apt/lists/*

RUN { \
    echo 'pcov.enabled=1'; \
    echo 'pcov.directory=/var/www/html/app'; \
    } > /usr/local/etc/php/conf.d/pcov.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=node:22-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -sf /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -sf /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

ARG WWWUSER=1000
ARG WWWGROUP=1000
RUN groupmod -g "${WWWGROUP}" www-data \
    && usermod -u "${WWWUSER}" -g "${WWWGROUP}" www-data

COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

WORKDIR /var/www/html

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]
