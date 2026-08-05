# Dockerfile — Sentinel V5.0 Command & Control
# Multi-stage: Composer deps separate from PHP runtime
# Pattern: llama.cpp build-time-only tools excluded from runtime image

# Stage 1: Composer dependency builder
FROM composer:2.7 AS composer-builder
WORKDIR /build
COPY composer.json composer.lock* ./
# --no-dev: exclude phpunit and dev tools from production
# --optimize-autoloader: generate classmap for faster PSR-4 resolution
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress

# Stage 2: PHP runtime (Apache)
FROM php:8.3-apache AS runtime

# Enable required Apache modules
RUN a2enmod rewrite headers

# Install PHP extensions required by Sentinel
RUN apt-get update && apt-get install -y --no-install-recommends \
      libpq-dev \
      curl \
    && docker-php-ext-install pdo pdo_mysql pdo_pgsql opcache \
    && rm -rf /var/lib/apt/lists/*

# PHP production hardening
RUN { \
      echo 'opcache.enable=1'; \
      echo 'opcache.revalidate_freq=0'; \
      echo 'display_errors=Off'; \
      echo 'log_errors=On'; \
      echo 'error_log=/dev/stderr'; \
      echo 'expose_php=Off'; \
    } > /usr/local/etc/php/conf.d/sentinel-prod.ini

# Apache virtual host — DocumentRoot points to public/ (Sentinel web root)
RUN { \
      echo '<VirtualHost *:80>'; \
      echo '    DocumentRoot /var/www/html/public'; \
      echo '    <Directory /var/www/html/public>'; \
      echo '        Options -Indexes +FollowSymLinks'; \
      echo '        AllowOverride All'; \
      echo '        Require all granted'; \
      echo '    </Directory>'; \
      echo '    ErrorLog /dev/stderr'; \
      echo '    CustomLog /dev/stdout combined'; \
      echo '</VirtualHost>'; \
    } > /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

# Copy vendor from composer-builder — no composer binary in runtime image
COPY --from=composer-builder /build/vendor ./vendor

# Copy application source
COPY . .

# Remove dev files and test artifacts from production image
RUN rm -rf tests/ .git/ phpunit.xml \
    && find . -name "*.md" -not -path "./vendor/*" -delete

# www-data already owns Apache process; align filesystem ownership
RUN chown -R www-data:www-data /var/www/html

ENV APP_ENV=production
ENV SENTINEL_DEBUG=0

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
    CMD curl -sf http://localhost:80/ || exit 1

# Apache entrypoint from base image; runs as www-data (uid 33)
