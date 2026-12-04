FROM php:8.4-apache

# ==========================================
# INSTALL REQUIRED PHP EXTENSIONS
# ==========================================

RUN apt-get update \
    && apt-get install -y libonig-dev ca-certificates \
    && docker-php-ext-install pdo pdo_mysql mysqli mbstring \
    && rm -rf /var/lib/apt/lists/*


# ==========================================
# ENABLE APACHE MODULES
# ==========================================

RUN a2enmod rewrite headers


# ==========================================
# APPLICATION DIRECTORY
# ==========================================

WORKDIR /var/www/html

COPY . /var/www/html/


# ==========================================
# UPLOAD DIRECTORY PERMISSIONS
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
# SSL CERTIFICATE DIRECTORY
# ==========================================

RUN mkdir -p /var/www/html/certificates \
    && chmod 755 /var/www/html/certificates


# ==========================================
# PHP CONFIGURATION
# ==========================================

RUN printf "upload_max_filesize=5M\npost_max_size=10M\nmemory_limit=128M\ndisplay_errors=Off\nlog_errors=On\nsession.save_handler=files\nsession.save_path=/var/lib/php/sessions\nsession.gc_maxlifetime=28800\nsession.use_strict_mode=1\nsession.use_only_cookies=1\n" \
    > /usr/local/etc/php/conf.d/corelane.ini


# ==========================================
# APACHE SECURITY CONFIGURATION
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


# ==========================================
# STARTUP SCRIPT
# ==========================================

COPY scripts/start.sh /usr/local/bin/corelane-start.sh

RUN sed -i 's/\r$//' /usr/local/bin/corelane-start.sh \
    && chmod +x /usr/local/bin/corelane-start.sh


EXPOSE 10000


CMD ["/bin/sh", "/usr/local/bin/corelane-start.sh"]