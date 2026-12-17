FROM php:8.2-apache

RUN docker-php-ext-install mysqli \
    && printf 'PassEnv DB_HOST DB_USER DB_PASS DB_NAME\n' > /etc/apache2/conf-enabled/pass-db-env.conf
