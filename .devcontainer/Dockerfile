# Mega Inspire development container: PHP 8.3 (+ Xdebug, Composer) with the extensions the app needs.
# Node 22 is added by a dev container feature; PostgreSQL 16 runs as a separate service (docker-compose.yml).
FROM mcr.microsoft.com/devcontainers/php:1-8.3-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libpq-dev libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libwebp-dev \
        postgresql-client shellcheck \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pgsql intl zip gd bcmath exif pcntl \
    && rm -rf /var/lib/apt/lists/*

# Same limits as production (deploy/php/99-megainspire.ini); Xdebug stays quiet when no debugger listens.
RUN { \
        echo 'memory_limit = 512M'; \
        echo 'upload_max_filesize = 10M'; \
        echo 'post_max_size = 30M'; \
        echo 'max_file_uploads = 20'; \
        echo 'date.timezone = Asia/Kuala_Lumpur'; \
        echo 'xdebug.log_level = 0'; \
    } > /usr/local/etc/php/conf.d/zz-megainspire.ini
