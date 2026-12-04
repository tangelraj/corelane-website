FROM php:8.4-apache

# ==========================================
# INSTALL PHP EXTENSIONS
# ==========================================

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


# ==========================================
# ENABLE APACHE MODULES
# ==========================================

RUN a2enmod rewrite headers


# ==========================================
# PROJECT DIRECTORY
# ==========================================

WORKDIR /var/www/html

COPY . /var/www/html/


# ==========================================
# UPLOAD DIRECTORY
# ==========================================

RUN mkdir -p /var/www/html/uploads/settings \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 755 /var/www/html/uploads


# ==========================================
# PHP SESSION DIRECTORY
# ==========================================

RUN mkdir -p /var/lib/php/sessions \
    && chown -R www-data:www-data /var/lib/php/sessions \
    && chmod 700 /var/lib/php/sessions


# ==========================================
# PHP CONFIGURATION
# ==========================================

RUN printf "upload_max_filesize=5M\npost_max_size=10M\nmemory_limit=128M\ndisplay_errors=Off\nlog_errors=On\nsession.save_handler=files\nsession.save_path=/var/lib/php/sessions\nsession.gc_maxlifetime=28800\nsession.use_strict_mode=1\nsession.use_only_cookies=1\n" \
    > /usr/local/etc/php/conf.d/corelane.ini


# ==========================================
# PROTECT PRIVATE DIRECTORIES
# ==========================================

RUN printf '<DirectoryMatch "^/var/www/html/(config|includes|admin/includes|scripts|database|certificates)(/|$)">\nRequire all denied\n</DirectoryMatch>\n<Directory "/var/www/html/uploads">\nOptions -Indexes -ExecCGI\nAllowOverride None\n<FilesMatch "(?i)\\.(php[0-9]*|phtml|phar)(\\.|$)">\nRequire all denied\n</FilesMatch>\n</Directory>\n' \
    > /etc/apache2/conf-available/corelane.conf \
    && a2enconf corelane


# ==========================================
# RENDER PORT CONFIGURATION
# ==========================================

RUN sed -i 's/Listen 80/Listen 10000/' \
    /etc/apache2/ports.conf \
    && sed -i 's/\*:80/\*:10000/' \
    /etc/apache2/sites-available/000-default.conf


EXPOSE 10000

CMD ["apache2-foreground"]