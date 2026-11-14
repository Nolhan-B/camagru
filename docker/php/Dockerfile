FROM php:8.3-fpm-alpine

RUN apk add --no-cache libpng libjpeg-turbo msmtp \
 && apk add --no-cache --virtual .build-deps libpng-dev libjpeg-turbo-dev \
 && docker-php-ext-configure gd --with-jpeg \
 && docker-php-ext-install -j"$(nproc)" gd pdo_mysql \
 && apk del .build-deps

COPY php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY entrypoint.sh /usr/local/bin/entrypoint.sh

WORKDIR /var/www

ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]
