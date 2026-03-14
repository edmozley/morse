FROM php:8.3-apache

# Install PHP extensions
RUN docker-php-ext-install pdo pdo_mysql

# Enable Apache mod_rewrite
RUN a2enmod rewrite

# Set document root to /var/www/html (default)
# The app expects to be served from /morse/ so we use an alias
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

# Copy application code
COPY . /var/www/html/morse/

# Use Docker-specific db config
RUN cp /var/www/html/morse/docker/dbconfig.docker.php /var/www/html/morse/dbconfig.php

# Set permissions
RUN chown -R www-data:www-data /var/www/html/morse

EXPOSE 80
