FROM php:8.2-apache

# Enable Apache rewrite and headers modules
RUN a2enmod rewrite headers

# Verify curl extension is built-in (do not reinstall curl)
RUN php -r "if (!extension_loaded('curl')) { fwrite(STDERR, 'curl extension missing\n'); exit(1); }"

# Install GD extension for safe image upload processing (PNG/JPEG/WebP)
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd \
    && rm -rf /var/lib/apt/lists/*

# Configure Apache AllowOverride All for .htaccess protection
RUN sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf "ServerName localhost\n" > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername

# Copy application source
COPY . /var/www/html/

# Ensure uploads directory exists and is writable by Apache
RUN mkdir -p /var/www/html/uploads \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 775 /var/www/html/uploads

# Production PHP defaults
RUN printf "expose_php=Off\ndisplay_errors=Off\nlog_errors=On\nupload_max_filesize=5M\npost_max_size=8M\n" > /usr/local/etc/php/conf.d/ajms-security.ini

EXPOSE 80

# Bind Apache dynamically to Render's $PORT inline (avoids CRLF/chmod issues)
CMD ["sh", "-c", "PORT=${PORT:-80}; sed -ri \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf; sed -ri \"s/<VirtualHost \\*:80>/<VirtualHost *:${PORT}>/g\" /etc/apache2/sites-available/000-default.conf; exec apache2-foreground"]
