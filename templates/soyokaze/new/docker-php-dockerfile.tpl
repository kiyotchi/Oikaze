# @generated Oikaze — dev image for the web service (pdo_mysql enabled)
FROM php:8.4-cli

# Oikaze-docker と同構成。追加の拡張が必要な場合の例:
#   RUN apt-get update && apt-get install -y --no-install-recommends \
#         libicu-dev libzip-dev libpng-dev \
#     && docker-php-ext-install intl zip gd
RUN docker-php-ext-install pdo_mysql

WORKDIR /app
