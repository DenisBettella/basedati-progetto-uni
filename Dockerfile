FROM php:7.4.16-apache

RUN docker-php-ext-install pdo pdo_mysql mysqli \
    && a2enmod rewrite

COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
WORKDIR /var/www/html

# --- AGGIUNGI QUESTE RIGHE DA QUI IN POI ---
# Copia l'entrypoint nel container (assumendo sia nella stessa cartella del Dockerfile)
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh

# Rendi lo script eseguibile
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# Imposta l'entrypoint e il comando predefinito di Apache
ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
