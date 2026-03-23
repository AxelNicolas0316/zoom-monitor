# =============================================================================
# Dockerfile - TESA Zoom Monitor
# =============================================================================
# Imagen PHP 8.2 Apache con extensiones necesarias para Zoom Monitor
# =============================================================================

FROM php:8.2-apache

# Metadatos
LABEL maintainer="Axel Palomino <apalomino@estud.tesa.edu.ec>"
LABEL description="TESA Zoom Monitor - Sistema de monitoreo de reuniones Zoom"
LABEL version="1.0.0"

# Variables de entorno
ENV APACHE_DOCUMENT_ROOT=/var/www/html
ENV PHP_VERSION=8.2

# Instalar dependencias del sistema
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    libcurl4-openssl-dev \
    libssl-dev \
    libicu-dev \
    unzip \
    nano \
    && docker-php-ext-configure intl \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip intl curl \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Habilitar módulos de Apache
RUN a2enmod rewrite headers ssl

# Configurar Apache
RUN sed -i -e 's|/var/www/html|${APACHE_DOCUMENT_ROOT}|g' /etc/apache2/sites-available/000-default.conf \
    && sed -i -e 's|DocumentRoot /var/www/html|DocumentRoot ${APACHE_DOCUMENT_ROOT}|g' /etc/apache2/sites-available/000-default.conf \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf

# Configurar PHP
RUN { \
    echo 'upload_max_filesize = 100M'; \
    echo 'post_max_size = 100M'; \
    echo 'memory_limit = 512M'; \
    echo 'max_execution_time = 300'; \
    echo 'max_input_time = 300'; \
    echo 'display_errors = Off'; \
    echo 'log_errors = On'; \
    echo 'error_log = /var/log/php/error.log'; \
    } > /usr/local/etc/php/conf.d/docker-php-prod.ini

# Crear directorio de logs PHP
RUN mkdir -p /var/log/php \
    && chown www-data:www-data /var/log/php

# Configurar usuario y permisos
RUN usermod -u 1000 www-data \
    && groupmod -g 1000 www-data

# Crear directorios necesarios
RUN mkdir -p /var/www/html/storage/sessions \
    /var/www/html/logs \
    /var/www/html/cache \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html/storage \
    && chmod -R 775 /var/www/html/logs \
    && chmod -R 775 /var/www/html/cache

# Cambiar directorio de trabajo
WORKDIR /var/www/html

# Copiar archivos del proyecto
COPY --chown=www-data:www-data . .

# Instalar Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Instalar dependencias de PHP (si existe composer.json)
RUN if [ -f composer.json ]; then \
    composer install --no-dev --optimize-autoloader --no-interaction; \
    fi

# Configurar cron para sincronización automática
RUN apt-get install -y cron \
    && echo "*/5 * * * * www-data /usr/local/bin/php /var/www/html/api/sync_zoom_data.php >> /var/log/cron_sync.log 2>&1" > /etc/cron.d/zoom-sync \
    && chmod 0644 /etc/cron.d/zoom-sync \
    && crontab /etc/cron.d/zoom-sync \
    && touch /var/log/cron_sync.log \
    && chmod 0644 /var/log/cron_sync.log

# Script de inicio personalizado
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# Exponer puerto 80 para Apache
EXPOSE 80

# Exponer puerto 443 para HTTPS (opcional)
EXPOSE 443

# Health check para verificar que el servicio esté funcionando
HEALTHCHECK --interval=30s --timeout=10s --start-period=40s --retries=3 \
    CMD curl -f http://localhost/ || exit 1

# Punto de entrada
ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]

# Comando por defecto
CMD ["apache2-foreground"]
