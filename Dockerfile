# Use official PHP with Apache
FROM php:8.2-apache

# Install PHP extensions
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Copy project files into Apache web root
COPY . /var/www/html/

# Set ownership to Apache user
RUN chown -R www-data:www-data /var/www/html

# Enable mod_rewrite for Apache (optional, useful for routing)
RUN a2enmod rewrite

# Expose HTTP port
EXPOSE 80

# Start Apache in foreground
CMD ["apache2-foreground"]
