FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers

# Block direct web access to internal directories and sensitive files
RUN printf '%s\n' \
    '<Directory /var/www/html/config>' \
    '    Require all denied' \
    '</Directory>' \
    '<Directory /var/www/html/includes>' \
    '    Require all denied' \
    '</Directory>' \
    '<Directory /var/www/html/scripts>' \
    '    Require all denied' \
    '</Directory>' \
    '<FilesMatch "\.(sql|md|docx|pdf|yml|yaml|sh)$">' \
    '    Require all denied' \
    '</FilesMatch>' \
    > /etc/apache2/conf-available/sms-security.conf \
    && a2enconf sms-security

WORKDIR /var/www/html
COPY . /var/www/html/
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh

RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh \
    && chown -R www-data:www-data /var/www/html

EXPOSE 10000
ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
