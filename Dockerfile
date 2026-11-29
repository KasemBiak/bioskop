FROM php:8.3-apache

# Aktifkan ekstensi PDO MySQL dan mod_rewrite
RUN docker-php-ext-install pdo pdo_mysql && a2enmod rewrite

# Salin seluruh file proyek ke root Apache
COPY . /var/www/html/

# Atur permission folder
RUN chown -R www-data:www-data /var/www/html

# Railway menggunakan variabel PORT dinamis
CMD sed -i "s/80/${PORT:-80}/g" /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf && apache2-foreground