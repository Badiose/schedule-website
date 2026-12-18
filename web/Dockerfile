FROM php:8.2-apache
RUN docker-php-ext-install pdo_mysql \
    && mkdir -p /var/lib/php/sessions \
    && chmod 0777 /var/lib/php/sessions \
    && echo "session.save_path=/var/lib/php/sessions" > /usr/local/etc/php/conf.d/session.ini
