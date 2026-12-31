FROM php:8.2-apache
RUN docker-php-ext-install pdo pdo_mysql

# Copiar archivos a la ruta web de Apache
COPY . /var/www/html/

# Copiar configuración de Apache
COPY 000-default.conf /etc/apache2/sites-available/000-default.conf

# Habilitar mod_rewrite y dar permisos de escritura a las carpetas de subida
RUN a2enmod rewrite
RUN mkdir -p /var/www/html/perfiles /var/www/html/uploads \
    && chmod -R 777 /var/www/html/perfiles /var/www/html/uploads

EXPOSE 80
