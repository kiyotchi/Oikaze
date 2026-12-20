# Oikaze example app — PHP 8.5 + Apache
FROM php:8.5-apache

# --- Apache: example/ を DocumentRoot にし、存在しないパスは index.php へ ---
COPY apache/oikaze.conf /etc/apache2/sites-available/000-default.conf
RUN a2enmod rewrite

# --- PHP 拡張: 開発でよく使う一式 ---
# 既定で同梱: mbstring, iconv, curl, openssl, sodium, dom/xml系, sqlite3, session, OPcache
RUN apt-get update && apt-get install -y --no-install-recommends \
        libicu-dev \
        libpng-dev \
        libjpeg-dev \
        libfreetype6-dev \
        libzip-dev \
        libxml2-dev \
        libmagickwand-dev \
        msmtp \
        nodejs \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql mysqli intl gd zip bcmath sockets pcntl exif soap

# xdebug / imagick は pecl で
# （xdebug は使う時だけ /usr/local/etc/php/conf.d/xx-xdebug.ini で mode=debug に変更）
RUN pecl install xdebug imagick \
    && echo "zend_extension=xdebug.so" > /usr/local/etc/php/conf.d/xx-xdebug.ini \
    && echo "xdebug.mode=off" >> /usr/local/etc/php/conf.d/xx-xdebug.ini \
    && echo "xdebug.client_host=host.docker.internal" >> /usr/local/etc/php/conf.d/xx-xdebug.ini \
    && echo "extension=imagick.so" > /usr/local/etc/php/conf.d/xx-imagick.ini

# --- Composer（composer:2 公式イメージからバイナリを借用） ---
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

# --- PHP 設定（mail() → Mailpit など） ---
COPY php/oikaze.ini /usr/local/etc/php/conf.d/oikaze.ini

COPY entrypoint.sh /usr/local/bin/oikaze-entrypoint
RUN chmod +x /usr/local/bin/oikaze-entrypoint

ENTRYPOINT ["oikaze-entrypoint"]
CMD ["apache2-foreground"]
