ARG PHP_VERSION
FROM php:${PHP_VERSION}-cli AS adf-tools

WORKDIR /app

ADD --chmod=0755 https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/
RUN install-php-extensions @composer mbstring xdebug

CMD [ "php" ]
