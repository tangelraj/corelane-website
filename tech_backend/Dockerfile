
FROM php:8.4-apache

# Install required PHP extensions
RUN apt-get update \
    && apt-get install -y \
        libonig-dev \
        ca-certificates \
    && docker-php-ext-install \
        pdo \
        pdo_mysql \
        mysqli \
        mbstring \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache modules
RUN a2enmod rewrite headers

# Configure working directory
WORKDIR /var/www/html

# Copy backend files
COPY . /var/www/html/

# Create uploads directory
RUN mkdir -p /var/www/html/uploads/settings \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 755 /var/www/html/uploads

# Configure PHP
RUN printf "upload_max_filesize=5M\npost_max_size=10M\nmemory_limit=128M\ndisplay_errors=Off\nlog_errors=On\n" \
    > /usr/local/etc/php/conf.d/corelane.ini

# Protect private directories and prevent PHP uploads from executing
RUN printf '<DirectoryMatch "^/var/www/html/(config|includes|admin/includes|scripts)(/|$)">\nRequire all denied\n</DirectoryMatch>\n<Directory "/var/www/html/uploads">\nOptions -Indexes -ExecCGI\nAllowOverride None\n<FilesMatch "(?i)\\.(php[0-9]*|phtml|phar)(\\.|$)">\nRequire all denied\n</FilesMatch>\n</Directory>\n' \
    > /etc/apache2/conf-available/corelane.conf \
    && a2enconf corelane

# Configure Render port
RUN sed -i 's/Listen 80/Listen 10000/' \
    /etc/apache2/ports.conf \
    && sed -i 's/\*:80/\*:10000/' \
    /etc/apache2/sites-available/000-default.conf

EXPOSE 10000

CMD ["apache2-foreground"]
